<?php

namespace app\controllers;

use flight\Engine;
use flight\net\Router;

class ProduitController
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

	private function requireAdmin(): void
	{
		$user = $this->app->session()->get('user');
		if (empty($user) || $user['role'] !== 'admin') {
			$this->flash('error', 'Action réservée à l\'administrateur.');
			$this->router->redirect('/produits', 302, true);
		}
	}

	public function index()
	{
		$db = $this->db();
		$q = trim($_GET['q'] ?? '');
		$categorie = (int) ($_GET['categorie'] ?? 0);
		$sort = $_GET['sort'] ?? 'nom';
		$dir = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
		$allowedSorts = ['reference', 'nom', 'prix_vente', 'stock_actuel', 'seuil_alerte', 'date_creation'];
		if (!in_array($sort, $allowedSorts, true)) {
			$sort = 'nom';
		}
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$perPage = 12;
		$offset = ($page - 1) * $perPage;

		$sql = 'SELECT p.id_produit, p.reference, p.nom, p.prix_achat, p.prix_vente, p.seuil_alerte,
			c.nom AS categorie, v.stock_actuel, v.statut
			FROM produit p
			LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
			LEFT JOIN v_stock_actuel v ON v.id_produit = p.id_produit';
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
			$sql .= ' WHERE ' . implode(' AND ', $wheres);
		}
		$sql .= ' ORDER BY ' . $sort . ' ' . $dir . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
		$stmt = $db->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();

		// total pour la pagination
		$countSql = 'SELECT COUNT(*) AS n FROM produit p';
		if ($wheres) {
			$countSql .= ' WHERE ' . implode(' AND ', $wheres);
			$countParams = $params;
		} else {
			$countParams = [];
		}
		$cstmt = $db->prepare($countSql);
		$cstmt->execute($countParams);
		$total = (int) $cstmt->fetch()['n'];
		$pages = max(1, (int) ceil($total / $perPage));

		// catégories pour le filtre
		$cats = $db->query('SELECT id_categorie, nom FROM categorie ORDER BY nom')->fetchAll();

		stock_render($this->app, 'produits/index', [
			'title' => 'Produits',
			'active' => '/produits',
			'rows' => $rows,
			'cats' => $cats,
			'q' => $q,
			'categorie' => $categorie,
			'sort' => $sort,
			'dir' => $dir,
			'page' => $page,
			'pages' => $pages,
			'total' => $total,
			'perPage' => $perPage,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Produits'],
			],
		]);
	}

	public function detail(int $id)
	{
		$db = $this->db();
		$stmt = $db->prepare('
			SELECT p.id_produit, p.reference, p.nom, p.description, p.id_categorie, c.nom AS categorie,
			       p.prix_achat, p.prix_vente, p.seuil_alerte, p.date_creation,
			       v.stock_actuel, v.statut
			FROM produit p
			LEFT JOIN categorie c ON c.id_categorie = p.id_categorie
			LEFT JOIN v_stock_actuel v ON v.id_produit = p.id_produit
			WHERE p.id_produit = ?');
		$stmt->execute([$id]);
		$produit = $stmt->fetch();
		if (!$produit) {
			$this->router->redirect('/produits', 302, true);
		}

		// Historique des mouvements (requête unique)
		$hist = $db->prepare('
			SELECT ms.id_mouvement, ms.quantite, ms.prix_unitaire, ms.motif, ms.date_mouvement,
			       tm.type, tm.libelle, u.nom AS utilisateur
			FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id_type_mouvement = ms.id_type_mouvement
			JOIN utilisateur u ON u.id_utilisateur = ms.id_utilisateur
			WHERE ms.id_produit = ?
			ORDER BY ms.date_mouvement DESC
			LIMIT 50');
		$hist->execute([$id]);
		$historique = $hist->fetchAll();

		stock_render($this->app, 'produits/detail', [
			'title' => 'Produit — ' . htmlspecialchars($produit['reference']),
			'active' => '/produits',
			'produit' => $produit,
			'historique' => $historique,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/produits', 'label' => 'Produits'],
				['label' => $produit['reference']],
			],
		]);
	}

	public function form(?int $id = null)
	{
		$produit = null;
		$errors = [];
		$values = ['reference' => '', 'nom' => '', 'description' => '', 'id_categorie' => '',
			'prix_achat' => '0.00', 'prix_vente' => '0.00', 'seuil_alerte' => '0'];

		if ($id !== null) {
			$stmt = $this->db()->prepare('SELECT * FROM produit WHERE id_produit = ?');
			$stmt->execute([$id]);
			$produit = $stmt->fetch();
			if (!$produit) {
				$this->router->redirect('/produits', 302, true);
			}
			$values = [
				'reference' => $produit['reference'],
				'nom' => $produit['nom'],
				'description' => $produit['description'] ?? '',
				'id_categorie' => $produit['id_categorie'] ?? '',
				'prix_achat' => number_format((float) $produit['prix_achat'], 2),
				'prix_vente' => number_format((float) $produit['prix_vente'], 2),
				'seuil_alerte' => (int) $produit['seuil_alerte'],
			];
		}

		$cats = $this->db()->query('SELECT id_categorie, nom FROM categorie ORDER BY nom')->fetchAll();

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$values = [
				'reference' => trim($_POST['reference'] ?? ''),
				'nom' => trim($_POST['nom'] ?? ''),
				'description' => trim($_POST['description'] ?? ''),
				'id_categorie' => trim($_POST['id_categorie'] ?? ''),
				'prix_achat' => trim($_POST['prix_achat'] ?? ''),
				'prix_vente' => trim($_POST['prix_vente'] ?? ''),
				'seuil_alerte' => trim($_POST['seuil_alerte'] ?? ''),
			];
			if ($values['reference'] === '') {
				$errors[] = 'La référence est requise.';
			}
			if ($values['nom'] === '') {
				$errors[] = 'Le nom du produit est requis.';
			}
			$prixAchat = $values['prix_achat'] === '' ? 0 : (float) $values['prix_achat'];
			$prixVente = $values['prix_vente'] === '' ? 0 : (float) $values['prix_vente'];
			$seuil = $values['seuil_alerte'] === '' ? 0 : (int) $values['seuil_alerte'];
			if ($prixAchat < 0) {
				$errors[] = 'Le prix d\'achat doit être positif ou nul.';
			}
			if ($prixVente < 0) {
				$errors[] = 'Le prix de vente doit être positif ou nul.';
			}
			if ($seuil < 0) {
				$errors[] = 'Le seuil d\'alerte doit être positif ou nul.';
			}
			// unicité de la référence
			$chk = $this->db()->prepare('SELECT COUNT(*) AS n FROM produit WHERE reference = ?' . ($id !== null ? ' AND id_produit <> ?' : ''));
			$chkParams = [$values['reference']];
			if ($id !== null) {
				$chkParams[] = $id;
			}
			$chk->execute($chkParams);
			if ((int) $chk->fetch()['n'] > 0) {
				$errors[] = 'Cette référence existe déjà.';
			}
			if (empty($errors)) {
				$db = $this->db();
				if ($id !== null) {
					$db->prepare('UPDATE produit SET reference=?, nom=?, description=?, id_categorie=?, prix_achat=?, prix_vente=?, seuil_alerte=? WHERE id_produit=?')
						->execute([$values['reference'], $values['nom'], $values['description'], $values['id_categorie'] ?: null, $prixAchat, $prixVente, $seuil, $id]);
					$this->flash('success', 'Produit mis à jour.');
					$this->router->redirect('/produits/' . $id, 302, true);
				} else {
					$db->prepare('INSERT INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte) VALUES (?, ?, ?, ?, ?, ?, ?)')
						->execute([$values['reference'], $values['nom'], $values['description'], $values['id_categorie'] ?: null, $prixAchat, $prixVente, $seuil]);
					$newId = (int) $db->lastInsertId();
					$this->flash('success', 'Produit créé.');
					$this->router->redirect('/produits/' . $newId, 302, true);
				}
			}
		}

		stock_render($this->app, 'produits/form', [
			'title' => $id !== null ? 'Modifier le produit' : 'Nouveau produit',
			'active' => '/produits',
			'produit' => $produit,
			'values' => $values,
			'errors' => $errors,
			'cats' => $cats,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/produits', 'label' => 'Produits'],
				['label' => $id !== null ? 'Modifier' : 'Nouveau'],
			],
		]);
	}

	public function delete(int $id)
	{
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			$this->router->redirect('/produits/' . $id, 302, true);
		}
		$this->requireAdmin();
		$db = $this->db();
		$stmt = $db->prepare('SELECT COUNT(*) AS n FROM mouvement_stock WHERE id_produit = ?');
		$stmt->execute([$id]);
		$count = (int) $stmt->fetch()['n'];
		if ($count > 0) {
			$this->flash('error', 'Ce produit ne peut pas être supprimé : il possède ' . $count . ' mouvement(s) de stock.');
			$this->router->redirect('/produits/' . $id, 302, true);
		}
		$db->prepare('DELETE FROM produit WHERE id_produit = ?')->execute([$id]);
		$this->flash('success', 'Produit supprimé.');
		$this->router->redirect('/produits', 302, true);
	}
}
