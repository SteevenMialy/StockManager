<?php

namespace app\controllers;

use app\utils\Csrf;
use app\utils\Idempotency;
use flight\Engine;

class EntreeController
{
	private const PER_PAGE = 15;

	public function __construct(protected Engine $app) {}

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
		return (int) ($user['id'] ?? $user['id_utilisateur'] ?? 0);
	}

	public function index()
	{
		$db = $this->db();
		$page = max(1, (int) ($_GET['page'] ?? 1));
		$total = (int) $db->query(
			"SELECT COUNT(*) FROM mouvement_stock ms
			 JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
			 WHERE tm.code = 'entree'"
		)->fetchColumn();
		$totalPages = max(1, (int) ceil($total / self::PER_PAGE));
		$page = min($page, $totalPages);
		$stmt = $db->prepare('
			SELECT ms.id, ms.quantite, ms.prix_unitaire, ms.motif, ms.date_mouvement,
			       p.reference, p.nom AS produit, f.nom AS fournisseur
			FROM mouvement_stock ms
			JOIN typemouvement tm ON tm.id = ms.id_type_mouvement
			JOIN produit p ON p.id = ms.id_produit
			LEFT JOIN fournisseur f ON f.id = ms.id_fournisseur
			WHERE tm.code = \'entree\'
			ORDER BY ms.date_mouvement DESC, ms.id DESC
			LIMIT ? OFFSET ?');
		$stmt->bindValue(1, self::PER_PAGE, \PDO::PARAM_INT);
		$stmt->bindValue(2, ($page - 1) * self::PER_PAGE, \PDO::PARAM_INT);
		$stmt->execute();
		$rows = $stmt->fetchAll();

		stock_render($this->app, 'entrees/index', [
			'title' => 'Entrées de stock',
			'active' => '/entrees',
			'rows' => $rows,
			'page' => $page,
			'totalPages' => $totalPages,
			'total' => $total,
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Entrées de stock'],
			],
		]);
	}

	public function form()
	{
		$produits = $this->db()->query('SELECT id AS id_produit, reference, nom FROM produit WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom')->fetchAll();
		$fournisseurs = $this->db()->query('SELECT id AS id_fournisseur, nom FROM fournisseur WHERE actif = 1 AND deleted_at IS NULL ORDER BY nom')->fetchAll();
		$values = ['id_produit' => '', 'quantite' => '', 'prix_unitaire' => '', 'id_fournisseur' => '',
			'motif' => '', 'date_mouvement' => date('Y-m-d\TH:i')];
		$errors = [];

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$csrfToken = $_POST['csrf_token'] ?? null;
			$values = [
				'id_produit' => trim($_POST['id_produit'] ?? ''),
				'quantite' => trim($_POST['quantite'] ?? ''),
				'prix_unitaire' => trim($_POST['prix_unitaire'] ?? ''),
				'id_fournisseur' => trim($_POST['id_fournisseur'] ?? ''),
				'motif' => trim($_POST['motif'] ?? ''),
				'date_mouvement' => trim($_POST['date_mouvement'] ?? ''),
			];
			$csrfValid = Csrf::isValid(is_string($csrfToken) ? $csrfToken : null);
			if (!$csrfValid) {
				$errors[] = 'Le formulaire a expiré. Rechargez la page et réessayez.';
			}
			// Nouvel essai d'un envoi déjà enregistré (réponse perdue) : pas de doublon.
			$idempotencyKey = Idempotency::fromRequest($_POST[Idempotency::FIELD] ?? null);
			$previous = $csrfValid ? Idempotency::previous($this->db(), $idempotencyKey, $this->userId(), '/entrees/ajouter') : null;
			if ($previous !== null) {
				$this->flash('success', $previous['message'] . ' Cette demande avait déjà été reçue : rien n’a été ajouté en double.');
				$this->app->redirect($previous['redirect']);
				return;
			}
			if ($values['id_produit'] === '') {
				$errors[] = 'Le produit est requis.';
			}
			$q = ctype_digit($values['quantite']) ? (int) $values['quantite'] : 0;
			if ($q <= 0) {
				$errors[] = 'La quantité doit être supérieure à 0.';
			}
			$price = is_numeric($values['prix_unitaire']) ? (float) $values['prix_unitaire'] : -1;
			if (!is_numeric($values['prix_unitaire']) || $price < 0) {
				$errors[] = 'Le prix unitaire doit être un nombre positif ou nul.';
			}
			if ($values['date_mouvement'] === '') {
				$values['date_mouvement'] = date('Y-m-d\TH:i');
			} else {
				$date = \DateTime::createFromFormat('!Y-m-d\TH:i', $values['date_mouvement']);
				if (!$date || $date->format('Y-m-d\TH:i') !== $values['date_mouvement']) {
					$errors[] = 'La date du mouvement est invalide.';
				}
			}
			$productId = ctype_digit($values['id_produit']) ? (int) $values['id_produit'] : 0;
			$supplierId = $values['id_fournisseur'] === '' ? null : (ctype_digit($values['id_fournisseur']) ? (int) $values['id_fournisseur'] : 0);
			$productExists = $this->db()->prepare('SELECT COUNT(*) FROM produit WHERE id = ? AND actif = 1 AND deleted_at IS NULL');
			$productExists->execute([$productId]);
			if ($productId < 1 || (int) $productExists->fetchColumn() !== 1) {
				$errors[] = 'Le produit sélectionné est invalide.';
			}
			if ($supplierId === 0) {
				$errors[] = 'Le fournisseur sélectionné est invalide.';
			} elseif ($supplierId !== null) {
				$supplierExists = $this->db()->prepare('SELECT COUNT(*) FROM fournisseur WHERE id = ? AND actif = 1 AND deleted_at IS NULL');
				$supplierExists->execute([$supplierId]);
				if ((int) $supplierExists->fetchColumn() !== 1) {
					$errors[] = 'Le fournisseur sélectionné est invalide.';
				}
			}
			if (empty($errors)) {
				$db = $this->db();
				$typeStmt = $db->prepare('SELECT id FROM typemouvement WHERE code = ? LIMIT 1');
				$typeStmt->execute(['entree']);
				$typeId = (int) $typeStmt->fetchColumn();
				$db->beginTransaction();
				try {
					$db->prepare('INSERT INTO mouvement_stock (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur)
						VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
						->execute([$productId, $typeId, $q, $price,
							$supplierId, $values['motif'], date('Y-m-d H:i:s', strtotime($values['date_mouvement'])), $this->userId()]);
					$message = 'Entrée de stock enregistrée (quantité : ' . $q . ').';
					Idempotency::remember($db, $idempotencyKey, $this->userId(), '/entrees/ajouter', '/entrees?added=1', $message);
					$db->commit();
					$this->flash('success', $message);
					$this->app->redirect('/entrees?added=1');
					return;
				} catch (\Throwable $e) {
					if ($db->inTransaction()) {
						$db->rollBack();
					}
					// Deux envois simultanés avec la même clé : le second a été annulé.
					$previous = Idempotency::previous($db, $idempotencyKey, $this->userId(), '/entrees/ajouter');
					if ($previous !== null) {
						$this->flash('success', $previous['message'] . ' Cette demande avait déjà été reçue : rien n’a été ajouté en double.');
						$this->app->redirect($previous['redirect']);
						return;
					}
					error_log('Stock entry failed: ' . $e->getMessage());
					$errors[] = 'Impossible d’enregistrer l’entrée de stock. Vérifiez les données et réessayez.';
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
			'csrf_token' => Csrf::token(),
			'added' => isset($_GET['added']),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Entrées de stock'],
				['label' => 'Nouvelle entrée'],
			],
		]);
	}
}
