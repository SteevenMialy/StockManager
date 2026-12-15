<?php

namespace app\controllers;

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

		$sql = 'SELECT p.id AS id_produit, p.reference, p.nom, p.prix_achat, p.prix_vente, p.seuil_alerte,
			c.nom AS categorie, v.stock_actuel,
			CASE WHEN v.stock_actuel <= 0 THEN \'Rupture\'
			     WHEN v.stock_actuel <= p.seuil_alerte THEN \'En alerte\'
			     ELSE \'Disponible\' END AS statut
			FROM produit p
			LEFT JOIN categorie c ON c.id = p.id_categorie
			LEFT JOIN v_stock_actuel v ON v.id_produit = p.id';
		$sql .= ' WHERE p.actif = 1 AND p.deleted_at IS NULL';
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
			$sql .= ' AND ' . implode(' AND ', $wheres);
		}
		$orderColumns = [
			'reference' => 'p.reference',
			'nom' => 'p.nom',
			'prix_achat' => 'p.prix_achat',
			'prix_vente' => 'p.prix_vente',
			'stock_actuel' => 'stock_actuel',
			'seuil_alerte' => 'p.seuil_alerte',
			'created_at' => 'p.created_at',
		];
		$orderColumn = $orderColumns[$sort];
		$sql .= ' ORDER BY ' . $orderColumn . ' ' . $dir . ' LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset;
		$stmt = $db->prepare($sql);
		$stmt->execute($params);
		$rows = $stmt->fetchAll();

		// total pour la pagination
		$countSql = 'SELECT COUNT(*) AS n FROM produit p WHERE p.actif = 1 AND p.deleted_at IS NULL';
		if ($wheres) {
			$countSql .= ' AND ' . implode(' AND ', $wheres);
			$countParams = $params;
		} else {
			$countParams = [];
		}
		$cstmt = $db->prepare($countSql);
		$cstmt->execute($countParams);
		$total = (int) $cstmt->fetch()['n'];
		$pages = max(1, (int) ceil($total / $perPage));

		// catégories pour le filtre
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
		$stmt = $db->prepare('
			SELECT p.id AS id_produit, p.reference, p.nom, p.description, p.id_categorie, c.nom AS categorie,
			       p.prix_achat, p.prix_vente, p.seuil_alerte, p.created_at AS date_creation,
			       v.stock_actuel,
			       CASE WHEN v.stock_actuel <= 0 THEN \'Rupture\'
			            WHEN v.stock_actuel <= p.seuil_alerte THEN \'En alerte\'
			            ELSE \'Disponible\' END AS statut
									FROM produit p
			LEFT JOIN categorie c ON c.id = p.id_categorie
			LEFT JOIN v_stock_actuel v ON v.id_produit = p.id
			WHERE p.id = ? AND p.actif = 1 AND p.deleted_at IS NULL');
		$stmt->execute([$id]);
		$produit = $stmt->fetch();
		if (!$produit) {
			$this->app->notFound();
			return;
		}

		// Historique des mouvements (requête unique)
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
			$stmt = $this->db()->prepare('SELECT *, id AS id_produit FROM produit WHERE id = ? AND actif = 1 AND deleted_at IS NULL');
			$stmt->execute([$id]);
			$produit = $stmt->fetch();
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

		$cats = $this->db()->query('SELECT id, nom FROM categorie WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom')->fetchAll();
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
			}
			if ($values['reference'] === '') {
				$errors[] = 'La référence est requise.';
			}
			if ($values['nom'] === '') {
				$errors[] = 'Le nom du produit est requis.';
			}
			$numericPattern = '/^\d+(?:\.\d{1,2})?$/';
			$prixAchat = is_numeric($values['prix_achat']) ? (float) $values['prix_achat'] : -1;
			$prixVente = is_numeric($values['prix_vente']) ? (float) $values['prix_vente'] : -1;
			$seuil = ctype_digit($values['seuil_alerte']) ? (int) $values['seuil_alerte'] : -1;
			if (!preg_match($numericPattern, $values['prix_achat']) || $prixAchat < 0) {
				$errors[] = 'Le prix d\'achat doit être positif ou nul.';
			}
			if (!preg_match($numericPattern, $values['prix_vente']) || $prixVente < 0) {
				$errors[] = 'Le prix de vente doit être positif ou nul.';
			}
			if (!ctype_digit($values['seuil_alerte']) || $seuil < 0) {
				$errors[] = 'Le seuil d\'alerte doit être positif ou nul.';
			}
			$categoryId = ctype_digit($values['id_categorie']) ? (int) $values['id_categorie'] : 0;
			if ($categoryId < 1 || !in_array($categoryId, array_column($cats, 'id'), false)) {
				$errors[] = 'Une catégorie valide est obligatoire.';
			}
			if (strlen($values['reference']) > 100 || strlen($values['nom']) > 200 || strlen($values['description']) > 2000) {
				$errors[] = 'Un ou plusieurs champs dépassent la longueur autorisée.';
			}
			// unicité de la référence
			$chk = $this->db()->prepare('SELECT COUNT(*) AS n FROM produit WHERE reference = ? AND actif = 1 AND deleted_at IS NULL' . ($id !== null ? ' AND id <> ?' : ''));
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
					$db->prepare('UPDATE produit SET reference=?, nom=?, description=?, id_categorie=?, prix_achat=?, prix_vente=?, seuil_alerte=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
						->execute([$values['reference'], $values['nom'], $values['description'], $categoryId, $prixAchat, $prixVente, $seuil, $id]);
					$this->flash('success', 'Produit mis à jour.');
					$this->app->redirect('/produits/' . $id);
				} else {
					$db->prepare('INSERT INTO produit (reference, nom, description, id_categorie, prix_achat, prix_vente, seuil_alerte) VALUES (?, ?, ?, ?, ?, ?, ?)')
						->execute([$values['reference'], $values['nom'], $values['description'], $categoryId, $prixAchat, $prixVente, $seuil]);
					$newId = (int) $db->lastInsertId();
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
		$db = $this->db();
		$csrfToken = $_POST['csrf_token'] ?? null;
		if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
			$this->flash('error', 'La demande de suppression est invalide.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		$stmt = $db->prepare('SELECT COUNT(*) AS n FROM mouvement_stock WHERE id_produit = ?');
		$stmt->execute([$id]);
		$count = (int) $stmt->fetch()['n'];
		if ($count > 0) {
			$this->flash('error', 'Ce produit ne peut pas être supprimé : il possède ' . $count . ' mouvement(s) de stock.');
			$this->app->redirect('/produits/' . $id);
			// redirect() n'arrête pas l'exécution : sans ce return, le produit était supprimé malgré l'erreur.
			return;
		}
		$softDelete = $db->prepare('UPDATE produit SET actif = 0, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
		$softDelete->execute([$id]);
		if ($softDelete->rowCount() > 0) {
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
		$stmt = $this->db()->prepare('SELECT COUNT(*) FROM mouvement_stock WHERE id_produit = ?');
		$stmt->execute([$id]);
		if ((int) $stmt->fetchColumn() > 0) {
			$this->flash('error', 'Suppression définitive impossible : ce produit possède des mouvements.');
			$this->app->redirect('/produits/' . $id);
			return;
		}
		$name = AuditLogger::targetName('produit', $id);
		$hardDelete = $this->db()->prepare('DELETE FROM produit WHERE id = ? AND deleted_at IS NOT NULL');
		$hardDelete->execute([$id]);
		if ($hardDelete->rowCount() > 0) {
			AuditLogger::log('hard_delete', 'produit', $id, ['nom' => $name]);
		}
		$this->flash('success', 'Produit supprimé définitivement.');
		$this->app->redirect('/produits');
	}
}
