<?php

declare(strict_types=1);

namespace app\models;

use DomainException;
use PDO;

/**
 * Corbeille : éléments supprimés logiquement (deleted_at renseigné) des
 * catégories, produits et fournisseurs, réunis dans une seule liste.
 */
final class Trash
{
    public const TYPES = [
        'categorie' => 'Catégorie',
        'produit' => 'Produit',
        'fournisseur' => 'Fournisseur',
    ];

    /** Une branche du UNION par type : même colonnes pour pouvoir trier et paginer ensemble. */
    private const SOURCES = [
        'categorie' => "SELECT 'categorie' AS type, id, NULL AS reference, nom, deleted_at FROM categorie WHERE deleted_at IS NOT NULL",
        'produit' => "SELECT 'produit' AS type, id, reference, nom, deleted_at FROM produit WHERE deleted_at IS NOT NULL",
        'fournisseur' => "SELECT 'fournisseur' AS type, id, NULL AS reference, nom, deleted_at FROM fournisseur WHERE deleted_at IS NOT NULL",
    ];

    public function __construct(private PDO $db)
    {
    }

    public static function normalizeType(mixed $type): string
    {
        return is_string($type) && isset(self::TYPES[$type]) ? $type : '';
    }

    public function count(string $type): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM (' . $this->union($type) . ')')->fetchColumn();
    }

    /**
     * Liste paginée, la plus récente d'abord. L'auteur de la suppression vient
     * du journal (dernière action soft_delete sur cet élément), s'il existe.
     */
    public function items(string $type, int $limit, int $offset): array
    {
        $statement = $this->db->prepare(
            "SELECT t.type, t.id, t.reference, t.nom,
                    datetime(t.deleted_at, 'localtime') AS supprime_le,
                    (SELECT u.nom FROM audit_log a
                     INNER JOIN utilisateur u ON u.id = a.id_utilisateur
                     WHERE a.action = 'soft_delete' AND a.cible_type = t.type AND a.cible_id = t.id
                     ORDER BY a.id DESC LIMIT 1) AS supprime_par,
                    CASE WHEN t.type = 'produit' THEN
                        (SELECT c.nom FROM produit p INNER JOIN categorie c ON c.id = p.id_categorie
                         WHERE p.id = t.id AND c.deleted_at IS NOT NULL)
                    END AS categorie_supprimee
             FROM (" . $this->union($type) . ") t
             ORDER BY t.deleted_at DESC, t.type, t.id DESC
             LIMIT ? OFFSET ?"
        );
        $statement->bindValue(1, $limit, PDO::PARAM_INT);
        $statement->bindValue(2, $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Restaure un élément. Règle des données liées : un produit dont la
     * catégorie est encore dans la corbeille n'est pas restauré, il faut
     * d'abord restaurer la catégorie. Restaurer une catégorie ne restaure pas
     * ses produits.
     *
     * @throws DomainException si l'élément est introuvable, déjà restauré ou bloqué
     */
    public function restore(string $type, int $id): void
    {
        if (!isset(self::TYPES[$type])) {
            throw new DomainException('Type d’élément inconnu.');
        }

        $this->db->exec('BEGIN IMMEDIATE');
        try {
            if ($type === 'produit') {
                $statement = $this->db->prepare(
                    'SELECT c.nom FROM produit p INNER JOIN categorie c ON c.id = p.id_categorie
                     WHERE p.id = ? AND c.deleted_at IS NOT NULL'
                );
                $statement->execute([$id]);
                $category = $statement->fetchColumn();
                if ($category !== false) {
                    throw new DomainException('Restaurez d’abord la catégorie « ' . $category . ' ».');
                }
            }

            $statement = $this->db->prepare(
                'UPDATE ' . $type . ' SET actif = 1, deleted_at = NULL, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND deleted_at IS NOT NULL'
            );
            $statement->execute([$id]);
            if ($statement->rowCount() === 0) {
                throw new DomainException('Cet élément est introuvable ou a déjà été restauré.');
            }
            $this->db->exec('COMMIT');
        } catch (\Throwable $exception) {
            $this->db->exec('ROLLBACK');
            throw $exception;
        }
    }

    private function union(string $type): string
    {
        return $type !== '' ? self::SOURCES[$type] : implode(' UNION ALL ', self::SOURCES);
    }
}
