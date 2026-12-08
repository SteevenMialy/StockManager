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
        $statement = $this->db->prepare('SELECT COUNT(*) FROM categorie WHERE nom LIKE ? COLLATE NOCASE');
        $statement->execute(['%' . $search . '%']);
        return (int) $statement->fetchColumn();
    }

    public function paginate(string $search, int $limit, int $offset): array
    {
        $statement = $this->db->prepare(
            'SELECT c.id, c.nom, c.actif, c.created_at,
                    (SELECT COUNT(*) FROM produit p WHERE p.id_categorie = c.id AND p.actif = 1) AS produits_actifs
             FROM categorie c
             WHERE c.nom LIKE ? COLLATE NOCASE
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
        $statement = $this->db->prepare('SELECT id, nom, actif FROM categorie WHERE id = ?');
        $statement->execute([$id]);
        $category = $statement->fetch(PDO::FETCH_ASSOC);
        return $category ?: null;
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
        $statement = $this->db->prepare('SELECT COUNT(*) FROM produit WHERE id_categorie = ? AND actif = 1');
        $statement->execute([$id]);
        return (int) $statement->fetchColumn();
    }

    public function delete(int $id): void
    {
        $statement = $this->db->prepare('DELETE FROM categorie WHERE id = ?');
        $statement->execute([$id]);
    }
}
