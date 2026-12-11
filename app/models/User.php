<?php

declare(strict_types=1);

namespace app\models;

use PDO;

final class User
{
    public function __construct(private PDO $db)
    {
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, nom, email, mot_de_passe, role, actif, email_verified_at, email_en_attente FROM utilisateur WHERE id = ?');
        $statement->execute([$id]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function createAccount(string $name, string $email, string $password): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO utilisateur (nom, email, mot_de_passe, role, actif)
             VALUES (?, ?, ?, 'visiteur', 1)"
        );
        $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        return (int) $this->db->lastInsertId();
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare('SELECT id FROM utilisateur WHERE email = ? COLLATE NOCASE LIMIT 1');
        $statement->execute([$email]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    /** Vrai si l'adresse est déjà utilisée par un autre compte (adresse actuelle ou en attente). */
    public function isEmailTaken(string $email, int $exceptId): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM utilisateur
             WHERE (email = ? COLLATE NOCASE OR email_en_attente = ? COLLATE NOCASE) AND id != ? LIMIT 1'
        );
        $statement->execute([$email, $email, $exceptId]);
        return $statement->fetchColumn() !== false;
    }

    public function findSessionById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, nom, email, role, actif, email_verified_at FROM utilisateur WHERE id = ?');
        $statement->execute([$id]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);
        return $user ?: null;
    }

    public function countForAdministration(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM utilisateur')->fetchColumn();
    }

    public function forAdministration(int $limit, int $offset): array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, email, role, actif, created_at
             FROM utilisateur ORDER BY nom COLLATE NOCASE, id LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, $limit, PDO::PARAM_INT);
        $statement->bindValue(2, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateRole(int $id, string $role): bool
    {
        $statement = $this->db->prepare("UPDATE utilisateur SET role = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND role != 'admin'");
        $statement->execute([$role, $id]);
        return $statement->rowCount() > 0;
    }

    public function updateName(int $id, string $name): void
    {
        $statement = $this->db->prepare('UPDATE utilisateur SET nom = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $statement->execute([$name, $id]);
    }

    public function updatePassword(int $id, string $password): void
    {
        $statement = $this->db->prepare('UPDATE utilisateur SET mot_de_passe = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $statement->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }
}
