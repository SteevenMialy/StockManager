<?php

namespace app\controllers;

use flight\Engine;
use flight\net\Router;

class SortieController
{
	public function __construct(protected Engine $app, protected Router $router) {}

	private function db()
	{
		return $this->app->db();
	}

	private function flash(string $type, string $msg): void
	{
		$this->app->session()->set('flash_' . $type, $msg);
	}

	private function userId(): int
	{
		$user = $this->app->session()->get('user');
		return (int) ($user['id_utilisateur'] ?? 0);
	}

	public function index()
	{
		$this->form();
	}

	public function form()
	{
		$produits = $this->db()->query('
			SELECT p.id_produit, p.reference, p.nom, v.stock_actuel
			FROM produit p
			LEFT JOIN v_stock_actuel v ON v.id_produit = p.id_produit
			ORDER BY p.nom')->fetchAll();
		$values = ['id_produit' => '', 'quantite' => '', 'motif' => 'vente'];
		$errors = [];
		$motifs = ['vente' => 'Vente', 'perte' => 'Perte', 'casse' => 'Casse'];

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$values = [
				'id_produit' => trim($_POST['id_produit'] ?? ''),
				'quantite' => trim($_POST['quantite'] ?? ''),
				'motif' => trim($_POST['motif'] ?? 'vente'),
			];
			if (!array_key_exists($values['motif'], $motifs)) {
				$values['motif'] = 'vente';
			}
			if ($values['id_produit'] === '') {
				$errors[] = 'Le produit est requis.';
			}
			$q = $values['quantite'] === '' ? 0 : (int) $values['quantite'];
			if ($q <= 0) {
				$errors[] = 'La quantité doit être supérieure à 0.';
			}
			if (empty($errors) && $values['id_produit'] !== '') {
				// Règle critique : vérifier le stock disponible via v_stock_actuel dans une transaction
				$db = $this->db();
				$db->beginTransaction();
				try {
					$stockStmt = $db->prepare('SELECT stock_actuel FROM v_stock_actuel WHERE id_produit = ?');
					$stockStmt->execute([(int) $values['id_produit']]);
					$row = $stockStmt->fetch();
					$dispo = $row ? (int) $row['stock_actuel'] : 0;
					if ($dispo < $q) {
						$db->rollBack();
						$errors[] = 'Stock insuffisant : ' . $dispo . ' disponible(s).';
					} else {
						$typeStmt = $db->prepare('SELECT id_type_mouvement FROM typemouvement WHERE type = ? LIMIT 1');
						$typeStmt->execute(['sortie']);
						$typeId = (int) $typeStmt->fetch()['id_type_mouvement'];
						$db->prepare('INSERT INTO mouvement_stock (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur)
							VALUES (?, ?, ?, NULL, NULL, ?, NOW(), ?)')
							->execute([(int) $values['id_produit'], $typeId, $q, $values['motif'], $this->userId()]);
						$db->commit();
						$this->flash('success', 'Sortie de stock enregistrée (quantité : ' . $q . ').');
						$this->router->redirect('/sorties', 302, true);
					}
				} catch (\Throwable $e) {
					if ($db->inTransaction()) {
						$db->rollBack();
					}
					$errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
				}
			}
		}

		stock_render($this->app, 'sorties/form', [
			'title' => 'Nouvelle sortie de stock',
			'active' => '/sorties',
			'produits' => $produits,
			'values' => $values,
			'errors' => $errors,
			'motifs' => $motifs,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Sorties de stock'],
			],
		]);
	}
}
