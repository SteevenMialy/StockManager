<?php

declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

final class PasswordReset
{
    /** Durée de validité d'un lien de réinitialisation. */
    public const TOKEN_LIFETIME_MINUTES = 30;
    /** Nombre maximal de demandes pour une même adresse sur la fenêtre. */
    public const MAX_REQUESTS_PER_EMAIL = 3;
    /** Nombre maximal de demandes depuis une même IP sur la fenêtre. */
    public const MAX_REQUESTS_PER_IP = 10;
    public const WINDOW_MINUTES = 60;

    public function __construct(private PDO $db)
    {
    }

    public function isRateLimited(string $email, string $ip): bool
    {
        $since = '-' . self::WINDOW_MINUTES . ' minutes';

        $byEmail = $this->db->prepare(
            "SELECT COUNT(*) FROM reinitialisation_mdp WHERE email = ? COLLATE NOCASE AND created_at > datetime('now', ?)"
        );
        $byEmail->execute([$email, $since]);
        if ((int) $byEmail->fetchColumn() >= self::MAX_REQUESTS_PER_EMAIL) {
            return true;
        }

        $byIp = $this->db->prepare(
            "SELECT COUNT(*) FROM reinitialisation_mdp WHERE ip = ? AND created_at > datetime('now', ?)"
        );
        $byIp->execute([$ip, $since]);
        return (int) $byIp->fetchColumn() >= self::MAX_REQUESTS_PER_IP;
    }

    /**
     * Enregistre une demande. Si le compte existe et est actif, crée un jeton
     * et renvoie sa valeur en clair (à envoyer par e-mail) ; sinon renvoie null.
     * La demande est enregistrée dans les deux cas pour la limitation.
     */
    public function createRequest(string $email, string $ip): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, email FROM utilisateur
             WHERE email = ? COLLATE NOCASE AND actif = 1 AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute([$email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($user === null) {
            $this->db->prepare('INSERT INTO reinitialisation_mdp (email, ip) VALUES (?, ?)')->execute([$email, $ip]);
            return null;
        }

        $token = bin2hex(random_bytes(32));

        $this->db->beginTransaction();
        try {
            // Un seul lien valide à la fois : les anciens jetons sont invalidés.
            $this->db->prepare(
                "UPDATE reinitialisation_mdp SET used_at = datetime('now')
                 WHERE id_utilisateur = ? AND token_hash IS NOT NULL AND used_at IS NULL"
            )->execute([(int) $user['id']]);

            $this->db->prepare(
                "INSERT INTO reinitialisation_mdp (email, id_utilisateur, token_hash, ip, expires_at)
                 VALUES (?, ?, ?, ?, datetime('now', ?))"
            )->execute([
                $email,
                (int) $user['id'],
                self::hashToken($token),
                $ip,
                '+' . self::TOKEN_LIFETIME_MINUTES . ' minutes',
            ]);
            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return ['user' => $user, 'token' => $token];
    }

    /**
     * Renvoie 'valid', 'expired', 'used' ou 'invalid' pour un jeton reçu.
     */
    public function tokenStatus(string $token): string
    {
        $row = $this->findByToken($token);
        if ($row === null) {
            return 'invalid';
        }
        if ($row['used_at'] !== null) {
            return 'used';
        }
        if ((int) $row['is_expired'] === 1) {
            return 'expired';
        }
        return 'valid';
    }

    /**
     * Change le mot de passe et consomme le jeton dans une même transaction.
     * Renvoie le statut du jeton : seul 'valid' signifie que le changement a eu lieu.
     */
    public function resetPassword(string $token, string $newPassword): string
    {
        $this->db->beginTransaction();
        try {
            $row = $this->findByToken($token);
            if ($row === null) {
                $this->db->rollBack();
                return 'invalid';
            }
            if ($row['used_at'] !== null) {
                $this->db->rollBack();
                return 'used';
            }
            if ((int) $row['is_expired'] === 1) {
                $this->db->rollBack();
                return 'expired';
            }

            // La condition "used_at IS NULL" garantit qu'un seul appel peut consommer le jeton.
            $consume = $this->db->prepare(
                "UPDATE reinitialisation_mdp SET used_at = datetime('now') WHERE id = ? AND used_at IS NULL"
            );
            $consume->execute([(int) $row['id']]);
            if ($consume->rowCount() !== 1) {
                $this->db->rollBack();
                return 'used';
            }

            $this->db->prepare(
                'UPDATE utilisateur SET mot_de_passe = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
            )->execute([password_hash($newPassword, PASSWORD_DEFAULT), (int) $row['id_utilisateur']]);

            $this->db->commit();
        } catch (Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        return 'valid';
    }

    /** Compte concerné par un jeton (utilisé ou non), pour le journal. */
    public function userIdForToken(string $token): ?int
    {
        $row = $this->findByToken($token);
        return $row === null ? null : (int) $row['id_utilisateur'];
    }

    private function findByToken(string $token): ?array
    {
        $statement = $this->db->prepare(
            "SELECT r.id, r.id_utilisateur, r.used_at,
                    CASE WHEN r.expires_at <= datetime('now') THEN 1 ELSE 0 END AS is_expired
             FROM reinitialisation_mdp r
             JOIN utilisateur u ON u.id = r.id_utilisateur
             WHERE r.token_hash = ? AND u.actif = 1 AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $statement->execute([self::hashToken($token)]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    private static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }
}
