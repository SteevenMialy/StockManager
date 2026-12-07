<?php

namespace app\controllers;

use flight\Engine;
use flight\net\Router;

class FournisseurController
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
		$search = trim($_GET['q'] ?? '');
		$sort = $_GET['sort'] ?? 'nom';
		$dir = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
		$allowedSorts = ['nom', 'contact', 'telephone', 'date_creation'];
		if (!in_array($sort, $allowedSorts, true)) {
			$sort = 'nom';
		}

		$sql = 'SELECT id_fournisseur, nom, contact, telephone, adresse, date_creation
			FROM fournisseur';
		$params = [];
		if ($search !== '') {
			$sql .= ' WHERE nom LIKE ? OR contact LIKE ? OR telephone LIKE ?';
			$like = '%' . $search . '%';
			$params = [$like, $like, $like];
		}
		$sql .= ' ORDER BY ' . $sort . ' ' . $dir;
		$stmt = $db->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();

		stock_render($this->app, 'fournisseurs/index', [
			'title' => 'Fournisseurs',
			'active' => '/fournisseurs',
			'rows' => $rows,
			'search' => $search,
			'sort' => $sort,
			'dir' => $dir,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Fournisseurs'],
			],
		]);
	}

	public function detail(int $id)
	{
		$db = $this->db();
		$stmt = $db->prepare('SELECT * FROM fournisseur WHERE id_fournisseur = ?');
		$stmt->execute([$id]);
		$fournisseur = $stmt->fetch();
		if (!$fournisseur) {
			$this->router->redirect('/fournisseurs?error=1', 302, true);
		}

		// Historique des entrées liées (requête unique, pas de N+1) avec nom du produit
		$hist = $db->prepare('
			SELECT ms.id_mouvement, ms.quantite, ms.prix_unitaire, ms.motif, ms.date_mouvement,
			       p.reference, p.nom AS produit
			FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id_type_mouvement = ms.id_type_mouvement
			JOIN produit p ON p.id_produit = ms.id_produit
			WHERE ms.id_fournisseur = ? AND tm.type = \'entree\'
			ORDER BY ms.date_mouvement DESC
		');
		$hist->execute([$id]);
		$historique = $hist->fetchAll();

		stock_render($this->app, 'fournisseurs/detail', [
			'title' => 'Fournisseur — ' . htmlspecialchars($fournisseur['nom']),
			'active' => '/fournisseurs',
			'fournisseur' => $fournisseur,
			'historique' => $historique,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/fournisseurs', 'label' => 'Fournisseurs'],
				['label' => $fournisseur['nom']],
			],
		]);
	}

	public function form(?int $id = null)
	{
		$fournisseur = null;
		$errors = [];
		$values = ['nom' => '', 'contact' => '', 'telephone' => '', 'adresse' => ''];

		if ($id !== null) {
			$stmt = $this->db()->prepare('SELECT * FROM fournisseur WHERE id_fournisseur = ?');
			$stmt->execute([$id]);
			$fournisseur = $stmt->fetch();
			if (!$fournisseur) {
				$this->router->redirect('/fournisseurs', 302, true);
			}
			$values = [
				'nom' => $fournisseur['nom'],
				'contact' => $fournisseur['contact'] ?? '',
				'telephone' => $fournisseur['telephone'] ?? '',
				'adresse' => $fournisseur['adresse'] ?? '',
			];
		}

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$values = [
				'nom' => trim($_POST['nom'] ?? ''),
				'contact' => trim($_POST['contact'] ?? ''),
				'telephone' => trim($_POST['telephone'] ?? ''),
				'adresse' => trim($_POST['adresse'] ?? ''),
			];
			if ($values['nom'] === '') {
				$errors[] = 'Le nom du fournisseur est requis.';
			}
			if ($values['telephone'] !== '' && !preg_match('/^\+?[0-9\s\-\/\(\)]{6,20}$/', $values['telephone'])) {
				$errors[] = 'Le téléphone saisi est invalide.';
			}
			if (empty($errors)) {
				$db = $this->db();
				if ($id !== null) {
					$db->prepare('UPDATE fournisseur SET nom=?, contact=?, telephone=?, adresse=? WHERE id_fournisseur=?')
						->execute([$values['nom'], $values['contact'], $values['telephone'], $values['adresse'], $id]);
					$this->flash('success', 'Fournisseur mis à jour.');
					$this->router->redirect('/fournisseurs/' . $id, 302, true);
				} else {
					$db->prepare('INSERT INTO fournisseur (nom, contact, telephone, adresse) VALUES (?, ?, ?, ?)')
						->execute([$values['nom'], $values['contact'], $values['telephone'], $values['adresse']]);
					$newId = (int) $db->lastInsertId();
					$this->flash('success', 'Fournisseur créé.');
					$this->router->redirect('/fournisseurs/' . $newId, 302, true);
				}
			}
		}

		stock_render($this->app, 'fournisseurs/form', [
			'title' => $id !== null ? 'Modifier le fournisseur' : 'Nouveau fournisseur',
			'active' => '/fournisseurs',
			'fournisseur' => $fournisseur,
			'values' => $values,
			'errors' => $errors,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/fournisseurs', 'label' => 'Fournisseurs'],
				['label' => $id !== null ? 'Modifier' : 'Nouveau'],
			],
		]);
	}

	public function delete(int $id)
	{
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			$this->router->redirect('/fournisseurs/' . $id, 302, true);
		}
		$db = $this->db();
		// Contrôle : bloquer si le fournisseur est lié à des mouvements de stock
		$stmt = $db->prepare('SELECT COUNT(*) AS n FROM mouvement_stock WHERE id_fournisseur = ?');
		$stmt->execute([$id]);
		$count = (int) $stmt->fetch()['n'];
		if ($count > 0) {
			$this->flash('error', 'Ce fournisseur ne peut pas être supprimé : il est lié à ' . $count . ' mouvement(s) de stock.');
			$this->router->redirect('/fournisseurs/' . $id, 302, true);
		}
		$db->prepare('DELETE FROM fournisseur WHERE id_fournisseur = ?')->execute([$id]);
		$this->flash('success', 'Fournisseur supprimé.');
		$this->router->redirect('/fournisseurs', 302, true);
	}
}
