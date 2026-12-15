<?php

declare(strict_types=1);

namespace app\models;

use app\utils\Lang;
use PDO;

final class UserPreference
{
    public function __construct(private PDO $db)
    {
    }

    /** Préférences d'un utilisateur, avec les valeurs par défaut s'il n'en a jamais enregistré. */
    public function forUser(int $userId): array
    {
        $statement = $this->db->prepare('SELECT langue, notifications FROM preference_utilisateur WHERE id_utilisateur = ?');
        $statement->execute([$userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC) ?: [];

        $language = (string) ($row['langue'] ?? Lang::DEFAULT);
        return [
            'langue' => isset(Lang::SUPPORTED[$language]) ? $language : Lang::DEFAULT,
            'notifications' => (int) ($row['notifications'] ?? 1) === 1,
        ];
    }

    public function save(int $userId, string $language, bool $notifications): void
    {
        $this->db->prepare(
            'INSERT INTO preference_utilisateur (id_utilisateur, langue, notifications, updated_at)
             VALUES (?, ?, ?, CURRENT_TIMESTAMP)
             ON CONFLICT(id_utilisateur) DO UPDATE SET
                langue = excluded.langue,
                notifications = excluded.notifications,
                updated_at = CURRENT_TIMESTAMP'
        )->execute([$userId, $language, $notifications ? 1 : 0]);
    }
}
