<?php

declare(strict_types=1);

namespace app\models;

use PDO;

final class Dashboard
{
    public function __construct(private PDO $db)
    {
    }

    public function indicators(): array
    {
        return [
            'stock_value' => (float) $this->db->query(
                'SELECT COALESCE(SUM(v.stock_actuel * p.prix_vente), 0)
                 FROM v_stock_actuel v
                 INNER JOIN produit p ON p.id = v.id_produit
                 WHERE p.actif = 1'
            )->fetchColumn(),
            'alert_count' => (int) $this->db->query(
                'SELECT COUNT(*) FROM v_stock_actuel v
                 INNER JOIN produit p ON p.id = v.id_produit
                 WHERE p.actif = 1 AND v.stock_actuel <= v.seuil_alerte'
            )->fetchColumn(),
            'today_movements' => (int) $this->db->query(
                "SELECT COUNT(*) FROM mouvement_stock WHERE date(date_mouvement, 'localtime') = date('now', 'localtime')"
            )->fetchColumn(),
            'month_movements' => (int) $this->db->query(
                "SELECT COUNT(*) FROM mouvement_stock
                 WHERE strftime('%Y-%m', date_mouvement, 'localtime') = strftime('%Y-%m', 'now', 'localtime')"
            )->fetchColumn(),
        ];
    }

    public function alerts(int $limit = 10): array
    {
        $statement = $this->db->prepare(
            'SELECT v.id_produit, v.reference, v.nom, v.stock_actuel, v.seuil_alerte,
                    c.nom AS categorie
             FROM v_stock_actuel v
             INNER JOIN produit p ON p.id = v.id_produit
             INNER JOIN categorie c ON c.id = v.id_categorie
             WHERE p.actif = 1 AND v.stock_actuel <= v.seuil_alerte
             ORDER BY v.stock_actuel ASC, v.nom COLLATE NOCASE
             LIMIT ?'
        );
        $statement->bindValue(1, $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
