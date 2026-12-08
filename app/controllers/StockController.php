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
			WHERE p.actif = 1';

		$summaryRows = $db->query($stockQuery)->fetchAll();
		$totaux = [
			'tous' => count($summaryRows),
			'alerte' => 0,
			'rupture' => 0,
			'stock_total' => 0,
		];
		foreach ($summaryRows as $row) {
			$totaux['stock_total'] += (int) $row['stock_actuel'];
			if ($row['statut'] === 'En alerte') {
				$totaux['alerte']++;
			} elseif ($row['statut'] === 'Rupture') {
				$totaux['rupture']++;
			}
		}

		$sql = 'SELECT * FROM (' . $stockQuery . ') AS stock';
		$params = [];
		if ($statut !== 'Tous') {
			$sql .= ' WHERE statut = ?';
			$params[] = $statut;
		}
		$sql .= ' ORDER BY ' . $sort . ' ' . $dir . ', id_produit ASC';
		$stmt = $db->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();

		stock_render($this->app, 'stock/index', [
			'title' => 'État du stock',
			'active' => '/stock',
			'rows' => $rows,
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
