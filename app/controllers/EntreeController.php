<?php

namespace app\controllers;

use flight\Engine;
use flight\net\Router;

class EntreeController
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
		$db = $this->db();
		$stmt = $db->prepare('
			SELECT ms.id_mouvement, ms.quantite, ms.prix_unitaire, ms.motif, ms.date_mouvement,
			       p.reference, p.nom AS produit, f.nom AS fournisseur
			FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id_type_mouvement = ms.id_type_mouvement
			JOIN produit p ON p.id_produit = ms.id_produit
			LEFT JOIN fournisseur f ON f.id_fournisseur = ms.id_fournisseur
			WHERE tm.type = \'entree\'
			ORDER BY ms.date_mouvement DESC
			LIMIT 50');
		$stmt->execute();
		$rows = $stmt->fetchAll();

		stock_render($this->app, 'entrees/index', [
			'title' => 'Entrées de stock',
			'active' => '/entrees',
			'rows' => $rows,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Entrées de stock'],
			],
		]);
	}

	public function form()
	{
		$produits = $this->db()->query('SELECT id_produit, reference, nom FROM produit ORDER BY nom')->fetchAll();
		$fournisseurs = $this->db()->query('SELECT id_fournisseur, nom FROM fournisseur ORDER BY nom')->fetchAll();
		$values = ['id_produit' => '', 'quantite' => '', 'prix_unitaire' => '', 'id_fournisseur' => '',
			'motif' => '', 'date_mouvement' => date('Y-m-d\H:i')];
		$errors = [];

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$values = [
				'id_produit' => trim($_POST['id_produit'] ?? ''),
				'quantite' => trim($_POST['quantite'] ?? ''),
				'prix_unitaire' => trim($_POST['prix_unitaire'] ?? ''),
				'id_fournisseur' => trim($_POST['id_fournisseur'] ?? ''),
				'motif' => trim($_POST['motif'] ?? ''),
				'date_mouvement' => trim($_POST['date_mouvement'] ?? ''),
			];
			if ($values['id_produit'] === '') {
				$errors[] = 'Le produit est requis.';
			}
			$q = $values['quantite'] === '' ? 0 : (int) $values['quantite'];
			if ($q <= 0) {
				$errors[] = 'La quantité doit être supérieure à 0.';
			}
			if ($values['prix_unitaire'] === '') {
				$errors[] = 'Le prix unitaire est requis.';
			}
			if ($values['date_mouvement'] === '') {
				$values['date_mouvement'] = date('Y-m-d H:i:s');
			}
			if (empty($errors)) {
				$db = $this->db();
				$typeStmt = $db->prepare('SELECT id_type_mouvement FROM typemouvement WHERE type = ? LIMIT 1');
				$typeStmt->execute(['entree']);
				$typeId = (int) $typeStmt->fetch()['id_type_mouvement'];
				$db->beginTransaction();
				try {
					$db->prepare('INSERT INTO mouvement_stock (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
						->execute([$values['id_produit'], $typeId, $q, $values['prix_unitaire'],
							$values['id_fournisseur'] ?: null, $values['motif'], $values['date_mouvement'], $this->userId()]);
					$db->commit();
					$this->flash('success', 'Entrée de stock enregistrée (quantité : ' . $q . ').');
					$this->router->redirect('/entrees?added=1', 302, true);
				} catch (\Throwable $e) {
					$db->rollBack();
					$errors[] = 'Erreur lors de l\'enregistrement : ' . $e->getMessage();
				}
			}
		}

		stock_render($this->app, 'entrees/form', [
			'title' => 'Nouvelle entrée de stock',
			'active' => '/entrees',
			'produits' => $produits,
			'fournisseurs' => $fournisseurs,
			'values' => $values,
			'errors' => $errors,
			'added' => isset($_GET['added']),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Entrées de stock'],
				['label' => 'Nouvelle entrée'],
			],
		]);
	}
}
