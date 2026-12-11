<?php

declare(strict_types=1);

namespace app\models;

use PDO;

final class Movement
{
    public function __construct(private PDO $db)
    {
    }

    public function count(array $filters): int
    {
        [$where, $params] = $this->buildWhere($filters);
        $statement = $this->db->prepare('SELECT COUNT(*) FROM mouvement_stock m INNER JOIN typemouvement tm ON tm.id = m.id_type_mouvement ' . $where);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function paginate(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildWhere($filters);
        $statement = $this->db->prepare(
            'SELECT m.id, m.quantite, m.prix_unitaire, m.motif, m.date_mouvement,
                    p.reference, p.nom AS produit, tm.code AS type_code, tm.libelle AS type,
                    f.nom AS fournisseur, u.nom AS utilisateur
             FROM mouvement_stock m
             INNER JOIN produit p ON p.id = m.id_produit
             INNER JOIN typemouvement tm ON tm.id = m.id_type_mouvement
             INNER JOIN utilisateur u ON u.id = m.id_utilisateur
             LEFT JOIN fournisseur f ON f.id = m.id_fournisseur ' . $where . '
             ORDER BY ' . $this->orderBy($filters) . '
             LIMIT ? OFFSET ?'
        );
        foreach ($params as $index => $param) {
            $statement->bindValue($index + 1, $param, PDO::PARAM_STR);
        }
        $statement->bindValue(count($params) + 1, $limit, PDO::PARAM_INT);
        $statement->bindValue(count($params) + 2, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function products(): array
    {
        return $this->db->query('SELECT id, reference, nom FROM produit WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function suppliers(): array
    {
        return $this->db->query('SELECT id, nom FROM fournisseur WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
    }

    public function users(): array
    {
        return $this->db->query('SELECT id, nom FROM utilisateur WHERE actif = 1 ORDER BY nom COLLATE NOCASE')->fetchAll(PDO::FETCH_ASSOC);
    }

    private function buildWhere(array $filters): array
    {
        $conditions = [];
        $params = [];
        if (in_array($filters['type'] ?? '', ['entree', 'sortie'], true)) {
            $conditions[] = 'tm.code = ?';
            $params[] = $filters['type'];
        }
        foreach (['product_id' => 'm.id_produit', 'supplier_id' => 'm.id_fournisseur', 'user_id' => 'm.id_utilisateur'] as $key => $column) {
            if (isset($filters[$key]) && ctype_digit((string) $filters[$key]) && (int) $filters[$key] > 0) {
                $conditions[] = $column . ' = ?';
                $params[] = (int) $filters[$key];
            }
        }
        if (!empty($filters['date_from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])) {
            $conditions[] = 'date(m.date_mouvement) >= ?';
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])) {
            $conditions[] = 'date(m.date_mouvement) <= ?';
            $params[] = $filters['date_to'];
        }
        return [$conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions), $params];
    }

    private function orderBy(array $filters): string
    {
        $columns = [
            'date' => 'm.date_mouvement',
            'type' => 'tm.code',
            'produit' => 'p.nom',
            'quantite' => 'm.quantite',
            'fournisseur' => 'f.nom',
            'utilisateur' => 'u.nom',
            'motif' => 'm.motif',
        ];
        $column = $columns[$filters['sort'] ?? 'date'] ?? $columns['date'];
        $direction = ($filters['direction'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        return $column . ' ' . $direction . ', m.id DESC';
    }
}
