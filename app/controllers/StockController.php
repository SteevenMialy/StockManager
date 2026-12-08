<?php

namespace app\controllers;

use flight\Engine;

class StockController
{
	public function __construct(protected Engine $app) {}

	private function db()
	{
		return $this->app->db();
	}

	public function index()
	{
		$db = $this->db();
		$statut = $_GET['statut'] ?? 'Tous';
		$sort = $_GET['sort'] ?? 'nom_produit';
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$perPage = 25;
		$dir = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
		$allowedSorts = ['reference', 'nom_produit', 'categorie', 'stock_actuel', 'seuil_alerte', 'statut'];
		if (!in_array($sort, $allowedSorts, true)) {
			$sort = 'nom_produit';
		}
		$allowedStatus = ['Tous', 'En alerte', 'Rupture'];
		if (!in_array($statut, $allowedStatus, true)) {
			$statut = 'Tous';
		}

		$stockQuery = '
			SELECT p.id AS id_produit, p.reference, p.nom AS nom_produit, c.nom AS categorie,
			       p.seuil_alerte, COALESCE(v.stock_actuel, 0) AS stock_actuel,
			       CASE WHEN COALESCE(v.stock_actuel, 0) <= 0 THEN \'Rupture\'
			            WHEN COALESCE(v.stock_actuel, 0) <= p.seuil_alerte THEN \'En alerte\'
			            ELSE \'Disponible\' END AS statut
			FROM produit p
			LEFT JOIN categorie c ON c.id = p.id_categorie
			LEFT JOIN v_stock_actuel v ON v.id_produit = p.id
			WHERE p.actif = 1 AND p.deleted_at IS NULL';

		$summary = $db->query(
			'SELECT COUNT(*) AS tous,
			        COALESCE(SUM(stock_actuel), 0) AS stock_total,
			        COALESCE(SUM(CASE WHEN stock_actuel <= 0 THEN 1 ELSE 0 END), 0) AS rupture,
			        COALESCE(SUM(CASE WHEN stock_actuel > 0 AND stock_actuel <= seuil_alerte THEN 1 ELSE 0 END), 0) AS alerte
			 FROM (' . $stockQuery . ') AS stock'
		)->fetch();
		$totaux = [
			'tous' => (int) $summary['tous'],
			'alerte' => (int) $summary['alerte'],
			'rupture' => (int) $summary['rupture'],
			'stock_total' => (int) $summary['stock_total'],
		];

		$sql = 'SELECT * FROM (' . $stockQuery . ') AS stock';
		$params = [];
		if ($statut !== 'Tous') {
			$sql .= ' WHERE statut = ?';
			$params[] = $statut;
		}
		$totalRows = $totaux['tous'];
		if ($statut !== 'Tous') {
			$countStatement = $db->prepare('SELECT COUNT(*) FROM (' . $stockQuery . ') AS stock WHERE statut = ?');
			$countStatement->execute([$statut]);
			$totalRows = (int) $countStatement->fetchColumn();
		}
		$totalPages = max(1, (int) ceil($totalRows / $perPage));
		$page = min($page, $totalPages);
		$sql .= ' ORDER BY ' . $sort . ' ' . $dir . ', id_produit ASC LIMIT ? OFFSET ?';
		$stmt = $db->prepare($sql);
		foreach ($params as $index => $param) {
			$stmt->bindValue($index + 1, $param, \PDO::PARAM_STR);
		}
		$stmt->bindValue(count($params) + 1, $perPage, \PDO::PARAM_INT);
		$stmt->bindValue(count($params) + 2, ($page - 1) * $perPage, \PDO::PARAM_INT);
		$stmt->execute();
		$rows = $stmt->fetchAll();

		stock_render($this->app, 'stock/index', [
			'title' => 'État du stock',
			'active' => '/stock',
			'rows' => $rows,
			'page' => $page,
			'totalPages' => $totalPages,
			'totalRows' => $totalRows,
			'statut' => $statut,
			'sort' => $sort,
			'dir' => $dir,
			'totaux' => $totaux,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'État du stock'],
			],
		]);
	}
}
