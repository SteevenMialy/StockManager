<?php

declare(strict_types=1);

namespace app\models;

use PDO;

final class Product
{
    public function __construct(private PDO $db)
    {
    }

    public function paginate(string $q, int $categorie, string $sort, string $dir, int $limit, int $offset): array
    {
        $allowedSorts = ['reference', 'nom', 'prix_achat', 'prix_vente', 'stock_actuel', 'seuil_alerte', 'created_at'];
        if (!in_array($sort, $allowedSorts, true)) {
            $sort = 'nom';
        }
        $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';

        $sql = 'SELECT p.id AS id_produit, p.reference, p.nom, p.description, p.id_categorie, p.prix_achat, p.prix_vente, p.seuil_alerte, p.created_at,
            c.nom AS categorie, v.stock_actuel,
            CASE WHEN v.stock_actuel <= 0 THEN \'Rupture\'
                 WHEN v.stock_actuel <= p.seuil_alerte THEN \'En alerte\'
                 ELSE \'Disponible\' END AS statut
            FROM produit p
            LEFT JOIN categorie c ON c.id = p.id_categorie
            LEFT JOIN v_stock_actuel v ON v.id_produit = p.id
            WHERE p.actif = 1 AND p.deleted_at IS NULL';
        $params = [];
        $wheres = [];
        if ($q !== '') {
            $wheres[] = '(p.reference LIKE ? OR p.nom LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($categorie > 0) {
            $wheres[] = 'p.id_categorie = ?';
            $params[] = $categorie;
        }
        if ($wheres) {
            $sql .= ' AND ' . implode(' AND ', $wheres);
        }
        $orderColumns = [
            'reference' => 'p.reference',
            'nom' => 'p.nom',
            'prix_achat' => 'p.prix_achat',
            'prix_vente' => 'p.prix_vente',
            'stock_actuel' => 'stock_actuel',
            'seuil_alerte' => 'p.seuil_alerte',
            'created_at' => 'p.created_at',
        ];
        $sql .= ' ORDER BY ' . $orderColumns[$sort] . ' ' . $dir . ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function count(string $q = '', int $categorie = 0): int
    {
        $sql = 'SELECT COUNT(*) AS n FROM produit p WHERE p.actif = 1 AND p.deleted_at IS NULL';
        $params = [];
        $wheres = [];
        if ($q !== '') {
            $wheres[] = '(p.reference LIKE ? OR p.nom LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($categorie > 0) {
            $wheres[] = 'p.id_categorie = ?';
            $params[] = $categorie;
        }
        if ($wheres) {
            $sql .= ' AND ' . implode(' AND ', $wheres);
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetch()['n'];
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT p.*, p.id AS id_produit, p.created_at AS date_creation,
                    c.nom AS categorie, v.stock_actuel,
                    CASE WHEN v.stock_actuel <= 0 THEN \'Rupture\'
                         WHEN v.stock_actuel <= p.seuil_alerte THEN \'En alerte\'
                         ELSE \'Disponible\' END AS statut
             FROM produit p
             LEFT JOIN categorie c ON c.id = p.id_categorie
             LEFT JOIN v_stock_actuel v ON v.id_produit = p.id
             WHERE p.id = ? AND p.actif = 1 AND p.deleted_at IS NULL'
        );
        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function movementCount(int $id): int
    {
        $statement = $this->db->prepare('SELECT COUNT(*) AS n FROM mouvement_stock WHERE id_produit = ?');
        $statement->execute([$id]);
        return (int) $statement->fetch()['n'];
    }

    public function countHistory(int $id, ?int $userId): int
    {
        $sql = 'SELECT COUNT(*) FROM mouvement_stock WHERE id_produit = ?';
        $params = [$id];
        if ($userId !== null) {
            $sql .= ' AND id_utilisateur = ?';
            $params[] = $userId;
        }
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return (int) $statement->fetchColumn();
    }

    public function history(int $id, ?int $userId, int $limit, int $offset): array
    {
        $sql = 'SELECT ms.id, ms.quantite, ms.prix_unitaire, ms.motif, ms.date_mouvement,
                       tm.code AS type, tm.libelle, u.nom AS utilisateur
                FROM mouvement_stock ms
                JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
                JOIN utilisateur u ON u.id = ms.id_utilisateur
                WHERE ms.id_produit = ?';
        $params = [$id];
        if ($userId !== null) {
            $sql .= ' AND ms.id_utilisateur = ?';
            $params[] = $userId;
        }
        $sql .= ' ORDER BY ms.date_mouvement DESC, ms.id DESC LIMIT ? OFFSET ?';
        $statement = $this->db->prepare($sql);
        $position = 1;
        foreach ($params as $param) {
            $statement->bindValue($position++, $param, PDO::PARAM_INT);
        }
        $statement->bindValue($position++, $limit, PDO::PARAM_INT);
        $statement->bindValue($position, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function permanentDelete(int $id): bool
    {
        if ($this->movementCount($id) > 0) {
            return false;
        }
        $statement = $this->db->prepare('DELETE FROM produit WHERE id = ? AND deleted_at IS NOT NULL');
        $statement->execute([$id]);
        return $statement->rowCount() > 0;
    }

    public function create(array $data): int
    {
        $statement = $this->db->prepare('INSERT INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $statement->execute([
            $data['reference'],
            $data['nom'],
            $data['description'],
            $data['id_categorie'],
            $data['prix_achat'],
            $data['prix_vente'],
            $data['seuil_alerte'],
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $statement = $this->db->prepare('UPDATE produit SET reference=?, nom=?, description=?, id_categorie=?, prix_achat=?, prix_vente=?, seuil_alerte=?, updated_at=CURRENT_TIMESTAMP WHERE id=?');
        $statement->execute([
            $data['reference'],
            $data['nom'],
            $data['description'],
            $data['id_categorie'],
            $data['prix_achat'],
            $data['prix_vente'],
            $data['seuil_alerte'],
            $id,
        ]);
        return $statement->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) AS n FROM mouvement_stock WHERE id_produit = ?');
        $statement->execute([$id]);
        if ((int) $statement->fetch()['n'] > 0) {
            return false;
        }
        $softDelete = $this->db->prepare('UPDATE produit SET actif = 0, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
        $softDelete->execute([$id]);
        return $softDelete->rowCount() > 0;
    }

    public function valider(array $data, ?int $idExclusion = null): array
    {
        $errors = [];
        $reference = trim((string) ($data['reference'] ?? ''));
        $nom = trim((string) ($data['nom'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $idCategorie = (string) ($data['id_categorie'] ?? '');
        $prixAchat = (string) ($data['prix_achat'] ?? '');
        $prixVente = (string) ($data['prix_vente'] ?? '');
        $seuil = (string) ($data['seuil_alerte'] ?? '');

        if ($reference === '') {
            $errors['reference'] = 'La référence est requise.';
        }
        if ($nom === '') {
            $errors['nom'] = 'Le nom du produit est requis.';
        }
        $numericPattern = '/^\d+(?:\.\d{1,2})?$/';
        $prixAchatNum = is_numeric($prixAchat) ? (float) $prixAchat : -1;
        $prixVenteNum = is_numeric($prixVente) ? (float) $prixVente : -1;
        $seuilNum = ctype_digit($seuil) ? (int) $seuil : -1;
        if (!preg_match($numericPattern, $prixAchat) || $prixAchatNum < 0) {
            $errors['prix_achat'] = 'Le prix d\'achat doit être positif ou nul.';
        }
        if (!preg_match($numericPattern, $prixVente) || $prixVenteNum < 0) {
            $errors['prix_vente'] = 'Le prix de vente doit être positif ou nul.';
        }
        if (!ctype_digit($seuil) || $seuilNum < 0) {
            $errors['seuil_alerte'] = 'Le seuil d\'alerte doit être positif ou nul.';
        }
        $categoryId = ctype_digit($idCategorie) ? (int) $idCategorie : 0;
        if ($categoryId < 1) {
            $errors['id_categorie'] = 'Une catégorie valide est obligatoire.';
        } else {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM categorie WHERE id = ? AND actif = 1 AND deleted_at IS NULL');
            $stmt->execute([$categoryId]);
            if ((int) $stmt->fetchColumn() === 0) {
                $errors['id_categorie'] = 'Une catégorie valide est obligatoire.';
            }
        }
        if (strlen($reference) > 100 || strlen($nom) > 200 || strlen($description) > 2000) {
            $errors['longueur'] = 'Un ou plusieurs champs dépassent la longueur autorisée.';
        }
        if ($reference !== '') {
            $sql = 'SELECT COUNT(*) AS n FROM produit WHERE reference = ? AND actif = 1 AND deleted_at IS NULL';
            $params = [$reference];
            if ($idExclusion !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $idExclusion;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            if ((int) $stmt->fetch()['n'] > 0) {
                $errors['reference'] = 'Cette référence existe déjà.';
            }
        }

        return $errors;
    }
}
