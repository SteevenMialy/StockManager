<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Product;
use app\Utils\AuditLogger;
use app\Utils\Csrf;
use flight\Engine;

class ProduitController
{
	private const HISTORY_PER_PAGE = 15;

	private Product $products;

	public function __construct(protected Engine $app)
	{
		$this->products = new Product($app->db());
	}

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
			$this->app->redirect('/produits');
		}
	}

	public function index()
	{
		$db = $this->db();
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

		$cats = $db->query('SELECT id, nom FROM categorie WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom')->fetchAll();
		$cats = array_map(static function (array $category): array {
			$category['id_categorie'] = $category['id'];
			return $category;
		}, $cats);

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
		$db = $this->db();
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$produit = $this->products->findById($id);
		if (!$produit) {
			$this->app->notFound();
			return;
		}

		$currentUser = $_SESSION['user'] ?? [];
		$historySql = '
			SELECT ms.id, ms.quantite, ms.prix_unitaire, ms.motif, ms.date_mouvement,
			       tm.code AS type, tm.libelle, u.nom AS utilisateur
			FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
			JOIN utilisateur u ON u.id = ms.id_utilisateur
			WHERE ms.id_produit = ?';
		$historyParams = [$id];
		if (!in_array($currentUser['role'] ?? '', ['gestionnaire', 'admin'], true)) {
			$historySql .= ' AND ms.id_utilisateur = ?';
			$historyParams[] = (int) ($currentUser['id'] ?? 0);
		}
		$countSql = 'SELECT COUNT(*) FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
			JOIN utilisateur u ON u.id = ms.id_utilisateur
			WHERE ms.id_produit = ?';
		$countParams = [$id];
		if (!in_array($currentUser['role'] ?? '', ['gestionnaire', 'admin'], true)) {
			$countSql .= ' AND ms.id_utilisateur = ?';
			$countParams[] = (int) ($currentUser['id'] ?? 0);
		}
		$countStatement = $db->prepare($countSql);
		$countStatement->execute($countParams);
		$totalHistory = (int) $countStatement->fetchColumn();
		$totalHistoryPages = max(1, (int) ceil($totalHistory / self::HISTORY_PER_PAGE));
		$page = min($page, $totalHistoryPages);
		$hist = $db->prepare($historySql . ' ORDER BY ms.date_mouvement DESC, ms.id DESC LIMIT ? OFFSET ?');
		foreach ($historyParams as $index => $param) {
			$hist->bindValue($index + 1, $param, \PDO::PARAM_INT);
		}
		$hist->bindValue(count($historyParams) + 1, self::HISTORY_PER_PAGE, \PDO::PARAM_INT);
		$hist->bindValue(count($historyParams) + 2, ($page - 1) * self::HISTORY_PER_PAGE, \PDO::PARAM_INT);
		$hist->execute();
		$historique = $hist->fetchAll();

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

		$db = $this->db();
		$cats = $db->query('SELECT id, nom FROM categorie WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom')->fetchAll();
		$cats = array_map(static function (array $category): array {
			$category['id_categorie'] = $category['id'];
			return $category;
		}, $cats);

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
			} else {
				$errs = $this->products->valider($values, $id);
				foreach ($errs as $msg) {
					$errors[] = $msg;
				}
				if (empty($errors)) {
					$categoryId = ctype_digit($values['id_categorie']) ? (int) $values['id_categorie'] : 0;
					$prixAchat = (float) $values['prix_achat'];
					$prixVente = (float) $values['prix_vente'];
					$seuil = (int) $values['seuil_alerte'];
					$data = [
						'reference' => $values['reference'],
						'nom' => $values['nom'],
						'description' => $values['description'],
						'id_categorie' => $categoryId,
						'prix_achat' => $prixAchat,
						'prix_vente' => $prixVente,
						'seuil_alerte' => $seuil,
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
					return;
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
		if (!$this->products->delete($id)) {
			$db = $this->db();
			$stmt = $db->prepare('SELECT COUNT(*) AS n FROM mouvement_stock WHERE id_produit = ?');
			$stmt->execute([$id]);
			$count = (int) $stmt->fetch()['n'];
			$this->flash('error', 'Ce produit ne peut pas être supprimé : il possède ' . $count . ' mouvement(s) de stock.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		AuditLogger::log('soft_delete', 'produit', $id, ['nom' => AuditLogger::targetName('produit', $id)]);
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
		$db = $this->db();
		$stmt = $db->prepare('SELECT COUNT(*) FROM mouvement_stock WHERE id_produit = ?');
		$stmt->execute([$id]);
		if ((int) $stmt->fetchColumn() > 0) {
			$this->flash('error', 'Suppression définitive impossible : ce produit possède des mouvements.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		$name = AuditLogger::targetName('produit', $id);
		$hardDelete = $db->prepare('DELETE FROM produit WHERE id = ? AND deleted_at IS NOT NULL');
		$hardDelete->execute([$id]);
		if ($hardDelete->rowCount() > 0) {
			AuditLogger::log('hard_delete', 'produit', $id, ['nom' => $name]);
		}
		$this->flash('success', 'Produit supprimé définitivement.');
		$this->app->redirect('/produits');
	}
}
