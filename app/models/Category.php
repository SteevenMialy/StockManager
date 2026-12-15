<?php

declare(strict_types=1);

namespace app\models;

use PDO;

final class Category
{
    public function __construct(private PDO $db)
    {
    }

    public function count(string $search = ''): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM categorie WHERE deleted_at IS NULL AND nom LIKE ? COLLATE NOCASE');
        $statement->execute(['%' . $search . '%']);
        return (int) $statement->fetchColumn();
    }

    public function paginate(string $search, int $limit, int $offset): array
    {
        $statement = $this->db->prepare(
            'SELECT c.id, c.nom, c.actif, c.created_at,
                    (SELECT COUNT(*) FROM produit p WHERE p.id_categorie = c.id AND p.actif = 1 AND p.deleted_at IS NULL) AS produits_actifs
             FROM categorie c
             WHERE c.deleted_at IS NULL AND c.nom LIKE ? COLLATE NOCASE
             ORDER BY c.nom COLLATE NOCASE
             LIMIT ? OFFSET ?'
        );
        $statement->bindValue(1, '%' . $search . '%', PDO::PARAM_STR);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->bindValue(3, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, nom, actif, deleted_at FROM categorie WHERE id = ? AND deleted_at IS NULL');
        $statement->execute([$id]);
        $category = $statement->fetch(PDO::FETCH_ASSOC);
        return $category ?: null;
    }

    public function activeList(): array
    {
        $statement = $this->db->query('SELECT id, nom FROM categorie WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom COLLATE NOCASE');
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(string $name, int $active): void
    {
        $statement = $this->db->prepare('INSERT INTO categorie (nom, actif) VALUES (?, ?)');
        $statement->execute([$name, $active]);
    }

    public function update(int $id, string $name, int $active): void
    {
        $statement = $this->db->prepare('UPDATE categorie SET nom = ?, actif = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $statement->execute([$name, $active, $id]);
    }

    public function activeProductCount(int $id): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM produit WHERE id_categorie = ? AND deleted_at IS NULL AND actif = 1');
        $statement->execute([$id]);
        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('UPDATE categorie SET actif = 0, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
        $statement->execute([$id]);
    }

    public function permanentDelete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM categorie WHERE id = ? AND deleted_at IS NOT NULL');
        $statement->execute([$id]);
    }
}
