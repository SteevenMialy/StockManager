<?php

namespace app\controllers;

use flight\Engine;
use flight\net\Router;

class StockController
{
	public function __construct(protected Engine $app, protected Router $router) {}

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

		$sql = 'SELECT id_produit, reference, nom_produit, categorie, seuil_alerte, stock_actuel, statut
			FROM v_stock_actuel';
		$params = [];
		if ($statut !== 'Tous') {
			$sql .= ' WHERE statut = ?';
			$params[] = $statut;
		}
		$sql .= ' ORDER BY ' . $sort . ' ' . $dir;
		$stmt = $db->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();

		$totaux = [
			'tous' => count($rows),
			'alerte' => 0,
			'rupture' => 0,
			'stock_total' => 0,
		];
		foreach ($rows as $r) {
			$totaux['stock_total'] += (int) ($r['stock_actuel'] ?? 0);
			if ($r['statut'] === 'En alerte') {
				$totaux['alerte']++;
			} elseif ($r['statut'] === 'Rupture') {
				$totaux['rupture']++;
			}
		}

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
