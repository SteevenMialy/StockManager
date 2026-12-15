<?php

declare(strict_types=1);

namespace app\models;

use PDO;

final class Dashboard
{
    public function __construct(private PDO $db)
    {
    }

    public function indicators(string $period = 'month', ?int $userId = null): array
    {
        $periodStart = $this->periodStart($period);
        $userFilter = $userId === null ? '' : ' AND id_utilisateur = ?';
        $today = $this->db->prepare(
            "SELECT COUNT(*) FROM mouvement_stock
             WHERE date(date_mouvement, 'localtime') = date('now', 'localtime'){$userFilter}"
        );
        $month = $this->db->prepare(
            "SELECT COUNT(*) FROM mouvement_stock
             WHERE strftime('%Y-%m', date_mouvement, 'localtime') = strftime('%Y-%m', 'now', 'localtime'){$userFilter}"
        );
        $periodCount = $this->db->prepare(
            "SELECT COUNT(*) FROM mouvement_stock WHERE date(date_mouvement, 'localtime') >= {$periodStart}{$userFilter}"
        );
        if ($userId !== null) {
            $today->execute([$userId]);
            $month->execute([$userId]);
            $periodCount->execute([$userId]);
        } else {
            $today->execute();
            $month->execute();
            $periodCount->execute();
        }
        return [
            'stock_value' => (float) $this->db->query(
                'SELECT COALESCE(SUM(v.stock_actuel * p.prix_vente), 0)
                 FROM v_stock_actuel v
                 INNER JOIN produit p ON p.id = v.id_produit
                 WHERE p.actif = 1 AND p.deleted_at IS NULL'
            )->fetchColumn(),
            'alert_count' => (int) $this->db->query(
                "SELECT COUNT(*) FROM (" . StockStatus::QUERY . ") AS stock
                 WHERE statut IN ('" . StockStatus::LOW . "', '" . StockStatus::RUPTURE . "')"
            )->fetchColumn(),
            'today_movements' => (int) $today->fetchColumn(),
            'month_movements' => (int) $month->fetchColumn(),
            'period_movements' => (int) $periodCount->fetchColumn(),
        ];
    }

    public function chartData(string $period = 'month', ?int $userId = null): array
    {
        $periodStart = $this->periodStart($period);
        $userFilter = $userId === null ? '' : ' AND m.id_utilisateur = ?';
        $statement = $this->db->prepare(
            "SELECT date(m.date_mouvement, 'localtime') AS jour,
                    SUM(CASE WHEN tm.code = 'entree' THEN m.quantite ELSE 0 END) AS entrees,
                    SUM(CASE WHEN tm.code = 'sortie' THEN m.quantite ELSE 0 END) AS sorties
             FROM mouvement_stock m
             INNER JOIN typemouvement tm ON tm.id = m.id_type_mouvement
             WHERE date(m.date_mouvement, 'localtime') >= {$periodStart}{$userFilter}
             GROUP BY jour ORDER BY jour"
        );
        if ($userId !== null) {
            $statement->execute([$userId]);
        } else {
            $statement->execute();
        }
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Produits en rupture ou sous leur seuil, les plus critiques en premier. */
    public function alerts(int $limit = 10): array
    {
        $statement = $this->db->prepare(
            "SELECT id_produit, reference, nom_produit AS nom, categorie, stock_actuel, seuil_alerte, statut
             FROM (" . StockStatus::QUERY . ") AS stock
             WHERE statut IN (?, ?)
             ORDER BY stock_actuel ASC, nom_produit COLLATE NOCASE
             LIMIT ?"
        );
        $statement->bindValue(1, StockStatus::RUPTURE, PDO::PARAM_STR);
        $statement->bindValue(2, StockStatus::LOW, PDO::PARAM_STR);
        $statement->bindValue(3, $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Résumé des alertes, calculé en base avec les mêmes requêtes que les
     * listes filtrées vers lesquelles chaque alerte renvoie.
     * $withOrders : inclure les commandes en retard (gestionnaire et admin).
     */
    public function alertSummary(bool $withOrders): array
    {
        $counts = $this->db->query(
            "SELECT COALESCE(SUM(CASE WHEN statut = '" . StockStatus::RUPTURE . "' THEN 1 ELSE 0 END), 0) AS rupture,
                    COALESCE(SUM(CASE WHEN statut = '" . StockStatus::LOW . "' THEN 1 ELSE 0 END), 0) AS low
             FROM (" . StockStatus::QUERY . ") AS stock"
        )->fetch(PDO::FETCH_ASSOC);

        return [
            'rupture' => (int) $counts['rupture'],
            'low_stock' => (int) $counts['low'],
            'late_orders' => $withOrders ? (new Order($this->db))->countLate() : null,
        ];
    }

    private function periodStart(string $period): string
    {
        return match ($period) {
            'day' => "date('now', 'localtime')",
            'week' => "date('now', '-6 days', 'localtime')",
            default => "date('now', 'start of month', 'localtime')",
        };
    }
}
