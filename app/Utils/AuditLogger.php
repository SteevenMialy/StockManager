<?php

declare(strict_types=1);

namespace app\utils;

use Flight;

use Throwable;

/**
 * Journal des actions sensibles (table audit_log).
 *
 * Usage : AuditLogger::log('soft_delete', 'produit', 12, ['nom' => 'Riz 5 kg']);
 * L'auteur est l'utilisateur connecté, sauf si $userId est fourni (ex. : une
 * connexion échouée n'a pas d'auteur connecté).
 */
final class AuditLogger
{
    /** Actions journalisées, avec leur libellé pour l'écran /admin/journal. */
    public const ACTIONS = [
        'login_success' => 'Connexion réussie',
        'login_failed' => 'Connexion échouée',
        'logout' => 'Déconnexion',
        'password_reset_requested' => 'Demande de réinitialisation du mot de passe',
        'password_reset_done' => 'Mot de passe réinitialisé',
        'email_verified' => 'Adresse e-mail vérifiée',
        'email_change_requested' => 'Demande de changement d’adresse e-mail',
        'email_changed' => 'Adresse e-mail modifiée',
        'role_changed' => 'Changement de rôle',
        'soft_delete' => 'Suppression (corbeille)',
        'hard_delete' => 'Suppression définitive',
        'restore' => 'Restauration',
        'order_status_changed' => 'Changement de statut de commande',
    ];

    /** Clés jamais écrites dans le journal, même si un appel les transmet par erreur. */
    private const SENSITIVE_KEY_PATTERN = '/pass|mot_de_passe|token|jeton|csrf|secret|hash/i';

    /** Types de cible dont on sait retrouver le nom. */
    private const TARGET_TABLES = [
        'produit' => 'produit',
        'fournisseur' => 'fournisseur',
        'categorie' => 'categorie',
        'utilisateur' => 'utilisateur',
    ];

    public static function log(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        array $details = [],
        ?int $userId = null
    ): void {
        try {
            $userId ??= isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
            $details = self::sanitize($details);
            Flight::db()->prepare(
                'INSERT INTO audit_log (action, id_utilisateur, cible_type, cible_id, details, ip, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $action,
                $userId,
                $targetType,
                $targetId,
                $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE),
                (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
                mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            ]);
        } catch (Throwable $exception) {
            // Le journal ne doit jamais empêcher l'action de l'utilisateur d'aboutir.
            error_log('AuditLogger : ' . $exception->getMessage());
        }
    }

    /**
     * Nom lisible d'un élément (à appeler AVANT une suppression définitive,
     * quand la ligne existe encore), pour que le journal reste compréhensible.
     */
    public static function targetName(string $type, int $id): ?string
    {
        if (!isset(self::TARGET_TABLES[$type])) {
            return null;
        }
        $statement = Flight::db()->prepare('SELECT nom FROM ' . self::TARGET_TABLES[$type] . ' WHERE id = ?');
        $statement->execute([$id]);
        $name = $statement->fetchColumn();
        return $name === false ? null : (string) $name;
    }

    /** Retire récursivement les clés sensibles. */
    private static function sanitize(array $details): array
    {
        $clean = [];
        foreach ($details as $key => $value) {
            if (is_string($key) && preg_match(self::SENSITIVE_KEY_PATTERN, $key) === 1) {
                continue;
            }
            $clean[$key] = is_array($value) ? self::sanitize($value) : $value;
        }
        return $clean;
    }
}
