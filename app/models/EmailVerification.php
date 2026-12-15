<?php

declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

final class EmailVerification
{
    /** Durée de validité d'un lien de vérification. */
    public const TOKEN_LIFETIME_HOURS = 24;
    /** Délai minimal entre deux envois pour un même compte. */
    public const RESEND_DELAY_SECONDS = 60;
    /** Nombre maximal d'envois par compte et par heure. */
    public const MAX_SENDS_PER_HOUR = 5;

    public function __construct(private PDO $db)
    {
    }

    /** Renvoie un message d'erreur si un nouvel envoi est trop rapproché, sinon null. */
    public function sendLimitError(int $userId): ?string
    {
        $recent = $this->db->prepare(
            "SELECT COUNT(*) FROM verification_email WHERE id_utilisateur = ? AND created_at > datetime('now', ?)"
        );
        $recent->execute([$userId, '-' . self::RESEND_DELAY_SECONDS . ' seconds']);
        if ((int) $recent->fetchColumn() > 0) {
            return 'Un lien vient déjà d\'être envoyé. Patientez une minute avant d\'en demander un autre.';
        }

        $recent->execute([$userId, '-1 hour']);
        if ((int) $recent->fetchColumn() >= self::MAX_SENDS_PER_HOUR) {
            return 'Trop de liens envoyés. Réessayez dans une heure.';
        }

        return null;
    }

    /**
     * Crée un jeton pour confirmer $email et renvoie sa valeur en clair (pour l'e-mail).
     * Les liens précédents du compte sont invalidés : seul le dernier fonctionne.
     */
    public function createToken(int $userId, string $email): string
    {
        $token = bin2hex(random_bytes(32));

        $this->db->beginTransaction();
        try {
            $this->invalidateTokens($userId);
            $this->db->prepare(
                "INSERT INTO verification_email (id_utilisateur, email, token_hash, expires_at)
                 VALUES (?, ?, ?, datetime('now', ?))"
            )->execute([$userId, $email, self::hashToken($token), '+' . self::TOKEN_LIFETIME_HOURS . ' hours']);
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return $token;
    }

    /** Enregistre la nouvelle adresse en attente ; l'adresse actuelle reste inchangée. */
    public function requestEmailChange(int $userId, string $newEmail): string
    {
        $this->db->prepare(
            'UPDATE utilisateur SET email_en_attente = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        )->execute([$newEmail, $userId]);

        return $this->createToken($userId, $newEmail);
    }

    public function cancelEmailChange(int $userId): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE utilisateur SET email_en_attente = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
            )->execute([$userId]);
            $this->invalidateTokens($userId);
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }
    }

    /**
     * Valide un lien. Renvoie ['status' => ..., 'type' => ...] où status vaut
     * 'valid', 'expired', 'used', 'invalid' ou 'taken' (adresse prise entre-temps)
     * et type vaut 'account' (adresse du compte) ou 'change' (nouvelle adresse).
     */
    public function confirm(string $token): array
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare(
                "SELECT v.id, v.id_utilisateur, v.email, v.used_at,
                        CASE WHEN v.expires_at <= datetime('now') THEN 1 ELSE 0 END AS is_expired,
                        u.email AS current_email, u.email_en_attente
                 FROM verification_email v
                 JOIN utilisateur u ON u.id = v.id_utilisateur
                 WHERE v.token_hash = ? AND u.actif = 1 AND u.deleted_at IS NULL
                 LIMIT 1"
            );
            $statement->execute([self::hashToken($token)]);
            $row = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

            $status = match (true) {
                $row === null => 'invalid',
                $row['used_at'] !== null => 'used',
                (int) $row['is_expired'] === 1 => 'expired',
                default => null,
            };
            if ($status !== null) {
                $this->db->rollBack();
                return ['status' => $status, 'type' => null];
            }

            $userId = (int) $row['id_utilisateur'];
            $email = (string) $row['email'];
            if (strcasecmp($email, (string) $row['current_email']) === 0) {
                $type = 'account';
            } elseif ($row['email_en_attente'] !== null && strcasecmp($email, (string) $row['email_en_attente']) === 0) {
                $type = 'change';
            } else {
                // Le lien concerne une adresse qui n'est plus celle du compte ni celle en attente.
                $this->db->rollBack();
                return ['status' => 'invalid', 'type' => null];
            }

            // La condition "used_at IS NULL" garantit qu'un seul appel peut consommer le jeton.
            $consume = $this->db->prepare(
                "UPDATE verification_email SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL"
            );
            $consume->execute([(int) $row['id']]);
            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return ['status' => 'used', 'type' => null];
            }

            if ($type === 'account') {
                $this->db->prepare(
                    'UPDATE utilisateur SET email_verified_at = COALESCE(email_verified_at, CURRENT_TIMESTAMP),
                            updated_at = CURRENT_TIMESTAMP WHERE id = ?'
                )->execute([$userId]);
            } else {
                $taken = $this->db->prepare('SELECT 1 FROM utilisateur WHERE email = ? COLLATE NOCASE AND id != ?');
                $taken->execute([$email, $userId]);
                if ($taken->fetchColumn() !== false) {
                    $this->db->rollBack();
                    return ['status' => 'taken', 'type' => $type];
                }

                // L'ancienne adresse n'est remplacée qu'ici, une fois la nouvelle confirmée.
                $this->db->prepare(
                    'UPDATE utilisateur SET email = email_en_attente, email_en_attente = NULL,
                            email_verified_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
                )->execute([$userId]);
            }

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return ['status' => 'valid', 'type' => $type, 'user_id' => $userId, 'email' => $email];
    }

    private function invalidateTokens(int $userId): void
    {
        $this->db->prepare(
            "UPDATE verification_email SET used_at = datetime('now') WHERE id_utilisateur = ? AND used_at IS NULL"
        )->execute([$userId]);
    }

    private static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
