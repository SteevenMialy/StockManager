<?php

namespace app\controllers;

use app\models\Category;
use app\models\Product;
use app\utils\AuditLogger;
use app\utils\Csrf;
use flight\Engine;

class ProduitController
{
	private const HISTORY_PER_PAGE = 15;

	private Product $products;

	public function __construct(protected Engine $app)
	{
		$this->products = new Product($app->db());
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
			$this->app->redirect('/produits');
		}
	}

	private function categories(): array
	{
		$cats = (new Category($this->app->db()))->activeList();
		return array_map(static function (array $category): array {
			$category['id_categorie'] = $category['id'];
			return $category;
		}, $cats);
	}

	public function index()
	{
		$q = trim($_GET['q'] ?? '');
		$categorie = (int) ($_GET['categorie'] ?? 0);
		$sort = $_GET['sort'] ?? 'nom';
		$dir = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
		$allowedSorts = ['reference', 'nom', 'prix_achat', 'prix_vente', 'stock_actuel', 'seuil_alerte', 'created_at'];
		if (!in_array($sort, $allowedSorts, true)) {
			$sort = 'nom';
		}
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$perPage = 12;
		$offset = ($page - 1) * $perPage;

		$rows = $this->products->paginate($q, $categorie, $sort, $dir, $perPage, $offset);
		$total = $this->products->count($q, $categorie);
		$pages = max(1, (int) ceil($total / $perPage));

		stock_render($this->app, 'produits/index', [
			'title' => 'Produits',
			'active' => '/produits',
			'rows' => $rows,
			'cats' => $this->categories(),
			'q' => $q,
			'categorie' => $categorie,
			'sort' => $sort,
			'dir' => $dir,
			'page' => $page,
			'pages' => $pages,
			'total' => $total,
			'perPage' => $perPage,
			'csrf_token' => Csrf::token(),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Produits'],
			],
		]);
	}

	public function detail(string $id)
	{
		$id = (int) $id;
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$produit = $this->products->findById($id);
		if (!$produit) {
			$this->app->notFound();
			return;
		}

		$currentUser = $_SESSION['user'] ?? [];
		$historyUserId = in_array($currentUser['role'] ?? '', ['gestionnaire', 'admin'], true)
			? null
			: (int) ($currentUser['id'] ?? 0);
		$totalHistory = $this->products->countHistory($id, $historyUserId);
		$totalHistoryPages = max(1, (int) ceil($totalHistory / self::HISTORY_PER_PAGE));
		$page = min($page, $totalHistoryPages);
		$historique = $this->products->history($id, $historyUserId, self::HISTORY_PER_PAGE, ($page - 1) * self::HISTORY_PER_PAGE);

		stock_render($this->app, 'produits/detail', [
			'title' => 'Produit — ' . htmlspecialchars($produit['reference']),
			'active' => '/produits',
			'produit' => $produit,
			'historique' => $historique,
			'history_page' => $page,
			'history_total_pages' => $totalHistoryPages,
			'history_total' => $totalHistory,
			'csrf_token' => Csrf::token(),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/produits', 'label' => 'Produits'],
				['label' => $produit['reference']],
			],
		]);
	}

	public function form(?string $id = null)
	{
		$id = $id !== null ? (int) $id : null;
		$produit = null;
		$errors = [];
		$values = ['reference' => '', 'nom' => '', 'description' => '', 'id_categorie' => '',
			'prix_achat' => '0.00', 'prix_vente' => '0.00', 'seuil_alerte' => '0'];

		if ($id !== null) {
			$produit = $this->products->findById($id);
			if (!$produit) {
				$this->app->notFound();
				return;
			}
			$values = [
				'reference' => $produit['reference'],
				'nom' => $produit['nom'],
				'description' => $produit['description'] ?? '',
				'id_categorie' => $produit['id_categorie'] ?? '',
				'prix_achat' => number_format((float) $produit['prix_achat'], 2, '.', ''),
				'prix_vente' => number_format((float) $produit['prix_vente'], 2, '.', ''),
				'seuil_alerte' => (int) $produit['seuil_alerte'],
			];
		}

		$cats = $this->categories();

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$csrfToken = $_POST['csrf_token'] ?? null;
			$values = [
				'reference' => trim($_POST['reference'] ?? ''),
				'nom' => trim($_POST['nom'] ?? ''),
				'description' => trim($_POST['description'] ?? ''),
				'id_categorie' => trim($_POST['id_categorie'] ?? ''),
				'prix_achat' => trim($_POST['prix_achat'] ?? ''),
				'prix_vente' => trim($_POST['prix_vente'] ?? ''),
				'seuil_alerte' => trim($_POST['seuil_alerte'] ?? ''),
			];
			if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
				$errors[] = 'Le formulaire a expiré. Rechargez la page et réessayez.';
			}
			$errors = array_merge($errors, array_values($this->products->valider($values, $id)));
			if (empty($errors)) {
				$data = [
					'reference' => $values['reference'],
					'nom' => $values['nom'],
					'description' => $values['description'],
					'id_categorie' => (int) $values['id_categorie'],
					'prix_achat' => (float) $values['prix_achat'],
					'prix_vente' => (float) $values['prix_vente'],
					'seuil_alerte' => (int) $values['seuil_alerte'],
				];
				if ($id !== null) {
					$this->products->update($id, $data);
					$this->flash('success', 'Produit mis à jour.');
					$this->app->redirect('/produits/' . $id);
				} else {
					$newId = $this->products->create($data);
					$this->flash('success', 'Produit créé.');
					$this->app->redirect('/produits/' . $newId);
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
			'csrf_token' => Csrf::token(),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/produits', 'label' => 'Produits'],
				['label' => $id !== null ? 'Modifier' : 'Nouveau'],
			],
		]);
	}

	public function delete(string $id)
	{
		$id = (int) $id;
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			$this->app->redirect('/produits/' . $id);
		}
		$this->requireAdmin();
		$csrfToken = $_POST['csrf_token'] ?? null;
		if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
			$this->flash('error', 'La demande de suppression est invalide.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		$count = $this->products->movementCount($id);
		if ($count > 0) {
			$this->flash('error', 'Ce produit ne peut pas être supprimé : il possède ' . $count . ' mouvement(s) de stock.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		if ($this->products->delete($id)) {
			AuditLogger::log('soft_delete', 'produit', $id, ['nom' => AuditLogger::targetName('produit', $id)]);
		}
		$this->flash('success', 'Produit supprimé.');
		$this->app->redirect('/produits');
	}

	public function permanentDelete(string $id)
	{
		$id = (int) $id;
		$this->requireAdmin();
		$csrfToken = $_POST['csrf_token'] ?? null;
		if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
			$this->flash('error', 'La demande de suppression définitive est invalide.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		if ($this->products->movementCount($id) > 0) {
			$this->flash('error', 'Suppression définitive impossible : ce produit possède des mouvements.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		$name = AuditLogger::targetName('produit', $id);
		if ($this->products->permanentDelete($id)) {
			AuditLogger::log('hard_delete', 'produit', $id, ['nom' => $name]);
		}
		$this->flash('success', 'Produit supprimé définitivement.');
		$this->app->redirect('/produits');
	}
}
