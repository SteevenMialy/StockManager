<?php

namespace app\controllers;

use app\utils\AuditLogger;
use app\utils\Csrf;
use flight\Engine;

class FournisseurController
{
	private const PER_PAGE = 15;
	private const HISTORY_PER_PAGE = 15;

	public function __construct(protected Engine $app) {}

	private function db()
	{
		return $this->app->db();
	}

	private function flash(string $type, string $msg): void
	{
		$this->app->session()->set('flash_' . $type, $msg);
	}

	public function index()
	{
		$db = $this->db();
		$search = trim($_GET['q'] ?? '');
		$sort = $_GET['sort'] ?? 'nom';
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$dir = strtolower($_GET['dir'] ?? 'asc') === 'desc' ? 'DESC' : 'ASC';
		$allowedSorts = ['nom', 'contact', 'telephone', 'created_at'];
		if (!in_array($sort, $allowedSorts, true)) {
			$sort = 'nom';
		}

		$where = ' WHERE deleted_at IS NULL';
		$params = [];
		if ($search !== '') {
			$where .= ' AND (nom LIKE ? OR contact LIKE ? OR telephone LIKE ?)';
			$like = '%' . $search . '%';
			$params = [$like, $like, $like];
		}
		$countStatement = $db->prepare('SELECT COUNT(*) FROM fournisseur' . $where);
		$countStatement->execute($params);
		$total = (int) $countStatement->fetchColumn();

		$sql = 'SELECT id AS id_fournisseur, nom, contact, telephone, adresse, created_at AS date_creation
			FROM fournisseur';
		$sql .= $where;
		$orderColumn = $sort === 'created_at' ? 'created_at' : $sort;
		$sql .= ' ORDER BY ' . $orderColumn . ' ' . $dir . ', id ASC LIMIT ? OFFSET ?';
		$stmt = $db->prepare($sql);
		foreach ($params as $index => $param) {
			$stmt->bindValue($index + 1, $param, \PDO::PARAM_STR);
		}
		$stmt->bindValue(count($params) + 1, self::PER_PAGE, \PDO::PARAM_INT);
		$totalPages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($page, $totalPages);
		$stmt->bindValue(count($params) + 2, ($page - 1) * self::PER_PAGE, \PDO::PARAM_INT);
		$stmt->execute();
		$rows = $stmt->fetchAll();

		stock_render($this->app, 'fournisseurs/index', [
			'title' => 'Fournisseurs',
			'active' => '/fournisseurs',
			'rows' => $rows,
			'search' => $search,
			'sort' => $sort,
			'dir' => $dir,
			'page' => $page,
			'totalPages' => $totalPages,
			'total' => $total,
			'perPage' => self::PER_PAGE,
			'csrf_token' => Csrf::token(),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Fournisseurs'],
			],
		]);
	}

	public function detail(string $id)
	{
		$id = (int) $id;
		$db = $this->db();
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$stmt = $db->prepare('SELECT id AS id_fournisseur, nom, contact, telephone, email, adresse, created_at AS date_creation FROM fournisseur WHERE id = ? AND deleted_at IS NULL');
		$stmt->execute([$id]);
		$fournisseur = $stmt->fetch();
		if (!$fournisseur) {
			$this->app->notFound();
			return;
		}

		// Historique des entrées liées (requête unique, pas de N+1) avec nom du produit
		$currentUser = $_SESSION['user'] ?? [];
		$historySql = '
			SELECT ms.id, ms.quantite, ms.prix_unitaire, ms.motif, ms.date_mouvement,
			       p.reference, p.nom AS produit
			FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
			JOIN produit p ON p.id = ms.id_produit
			WHERE ms.id_fournisseur = ? AND tm.code = \'entree\'';
		$historyParams = [$id];
		if (!in_array($currentUser['role'] ?? '', ['gestionnaire', 'admin'], true)) {
			$historySql .= ' AND ms.id_utilisateur = ?';
			$historyParams[] = (int) ($currentUser['id'] ?? 0);
		}
		$countSql = 'SELECT COUNT(*) FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
			JOIN produit p ON p.id = ms.id_produit
			WHERE ms.id_fournisseur = ? AND tm.code = \'entree\'';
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

		stock_render($this->app, 'fournisseurs/detail', [
			'title' => 'Fournisseur — ' . htmlspecialchars($fournisseur['nom']),
			'active' => '/fournisseurs',
			'fournisseur' => $fournisseur,
			'historique' => $historique,
			'history_page' => $page,
			'history_total_pages' => $totalHistoryPages,
			'history_total' => $totalHistory,
			'csrf_token' => Csrf::token(),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/fournisseurs', 'label' => 'Fournisseurs'],
				['label' => $fournisseur['nom']],
			],
		]);
	}

	public function form(?string $id = null)
	{
		$id = $id !== null ? (int) $id : null;
		$fournisseur = null;
		$errors = [];
		$values = ['nom' => '', 'contact' => '', 'telephone' => '', 'adresse' => ''];

		if ($id !== null) {
			$stmt = $this->db()->prepare('SELECT id AS id_fournisseur, nom, contact, telephone, adresse, created_at AS date_creation FROM fournisseur WHERE id = ? AND deleted_at IS NULL');
			$stmt->execute([$id]);
			$fournisseur = $stmt->fetch();
			if (!$fournisseur) {
				$this->app->notFound();
				return;
			}
			$values = [
				'nom' => $fournisseur['nom'],
				'contact' => $fournisseur['contact'] ?? '',
				'telephone' => $fournisseur['telephone'] ?? '',
				'adresse' => $fournisseur['adresse'] ?? '',
			];
		}

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$csrfToken = $_POST['csrf_token'] ?? null;
			$values = [
				'nom' => trim($_POST['nom'] ?? ''),
				'contact' => trim($_POST['contact'] ?? ''),
				'telephone' => trim($_POST['telephone'] ?? ''),
				'adresse' => trim($_POST['adresse'] ?? ''),
			];
			if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
				$errors[] = 'Le formulaire a expiré. Rechargez la page et réessayez.';
			}
			if ($values['nom'] === '') {
				$errors[] = 'Le nom du fournisseur est requis.';
			}
			if (!preg_match('/^\+?[0-9\s\-\/\(\)]{6,20}$/', $values['telephone'])) {
				$errors[] = 'Le téléphone saisi est invalide.';
			}
			if (strlen($values['nom']) > 150 || strlen($values['contact']) > 150 || strlen($values['adresse']) > 500) {
				$errors[] = 'Un ou plusieurs champs dépassent la longueur autorisée.';
			}
			if (empty($errors)) {
				$db = $this->db();
				if ($id !== null) {
					$db->prepare('UPDATE fournisseur SET nom=?, contact=?, telephone=?, adresse=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
						->execute([$values['nom'], $values['contact'], $values['telephone'], $values['adresse'], $id]);
					$this->flash('success', 'Fournisseur mis à jour.');
					$this->app->redirect('/fournisseurs/' . $id);
				} else {
					$db->prepare('INSERT INTO fournisseur (nom, contact, telephone, adresse) VALUES (?, ?, ?, ?)')
						->execute([$values['nom'], $values['contact'], $values['telephone'], $values['adresse']]);
					$newId = (int) $db->lastInsertId();
					$this->flash('success', 'Fournisseur créé.');
					$this->app->redirect('/fournisseurs/' . $newId);
				}
			}
		}

		stock_render($this->app, 'fournisseurs/form', [
			'title' => $id !== null ? 'Modifier le fournisseur' : 'Nouveau fournisseur',
			'active' => '/fournisseurs',
			'fournisseur' => $fournisseur,
			'values' => $values,
			'errors' => $errors,
			'csrf_token' => Csrf::token(),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['url' => '/fournisseurs', 'label' => 'Fournisseurs'],
				['label' => $id !== null ? 'Modifier' : 'Nouveau'],
			],
		]);
	}

	public function delete(string $id)
	{
		$id = (int) $id;
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			$this->app->redirect('/fournisseurs/' . $id);
		}
		$csrfToken = $_POST['csrf_token'] ?? null;
		if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
			$this->flash('error', 'La demande de suppression est invalide.');
			$this->app->redirect('/fournisseurs/' . $id);
			return;
		}
		$db = $this->db();
		// Contrôle : bloquer si le fournisseur est lié à des mouvements de stock
		$stmt = $db->prepare('SELECT COUNT(*) AS n FROM mouvement_stock WHERE id_fournisseur = ?');
		$stmt->execute([$id]);
		$count = (int) $stmt->fetch()['n'];
		if ($count > 0) {
			$this->flash('error', 'Ce fournisseur ne peut pas être supprimé : il est lié à ' . $count . ' mouvement(s) de stock.');
			$this->app->redirect('/fournisseurs/' . $id);
			return;
		}
		$softDelete = $db->prepare('UPDATE fournisseur SET actif = 0, deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND deleted_at IS NULL');
		$softDelete->execute([$id]);
		if ($softDelete->rowCount() > 0) {
			AuditLogger::log('soft_delete', 'fournisseur', $id, ['nom' => AuditLogger::targetName('fournisseur', $id)]);
		}
		$this->flash('success', 'Fournisseur supprimé.');
		$this->app->redirect('/fournisseurs');
	}

	public function permanentDelete(string $id)
	{
		$id = (int) $id;
		$csrfToken = $_POST['csrf_token'] ?? null;
		if (!Csrf::isValid(is_string($csrfToken) ? $csrfToken : null)) {
			$this->flash('error', 'La demande de suppression définitive est invalide.');
			$this->app->redirect('/fournisseurs/' . $id);
			return;
		}
		$stmt = $this->db()->prepare('SELECT COUNT(*) FROM mouvement_stock WHERE id_fournisseur = ?');
		$stmt->execute([$id]);
		if ((int) $stmt->fetchColumn() > 0) {
			$this->flash('error', 'Suppression définitive impossible : ce fournisseur possède des mouvements.');
			$this->app->redirect('/fournisseurs/' . $id);
			return;
		}
		$name = AuditLogger::targetName('fournisseur', $id);
		$hardDelete = $this->db()->prepare('DELETE FROM fournisseur WHERE id = ? AND deleted_at IS NOT NULL');
		$hardDelete->execute([$id]);
		if ($hardDelete->rowCount() > 0) {
			AuditLogger::log('hard_delete', 'fournisseur', $id, ['nom' => $name]);
		}
		$this->flash('success', 'Fournisseur supprimé définitivement.');
		$this->app->redirect('/fournisseurs');
	}
}
