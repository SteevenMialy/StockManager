<?php

namespace app\controllers;

use app\utils\Csrf;
use app\utils\Idempotency;
use flight\Engine;

class SortieController
{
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
		$this->form();
	}

	public function form()
	{
		$produits = $this->db()->query('
			SELECT p.id AS id_produit, p.reference, p.nom, v.stock_actuel
			FROM produit p
			LEFT JOIN v_stock_actuel v ON v.id_produit = p.id
			WHERE p.actif = 1 AND p.deleted_at IS NULL
			ORDER BY p.nom')->fetchAll();
		$values = ['id_produit' => '', 'quantite' => '', 'motif' => 'vente'];
		$errors = [];
		$motifs = ['vente' => 'Vente', 'perte' => 'Perte', 'casse' => 'Casse'];

		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$csrfToken = $_POST['csrf_token'] ?? null;
			$values = [
				'id_produit' => trim($_POST['id_produit'] ?? ''),
				'quantite' => trim($_POST['quantite'] ?? ''),
				'motif' => trim($_POST['motif'] ?? 'vente'),
			];
			$csrfValid = Csrf::isValid(is_string($csrfToken) ? $csrfToken : null);
			if (!$csrfValid) {
				$errors[] = 'Le formulaire a expiré. Rechargez la page et réessayez.';
			}
			// Nouvel essai d'un envoi déjà enregistré (réponse perdue) : pas de doublon.
			// Vérifié avant le contrôle du stock, qui a déjà baissé après le premier envoi.
			$idempotencyKey = Idempotency::fromRequest($_POST[Idempotency::FIELD] ?? null);
			$previous = $csrfValid ? Idempotency::previous($this->db(), $idempotencyKey, $this->userId(), '/sorties') : null;
			if ($previous !== null) {
				$this->flash('success', $previous['message'] . ' Cette demande avait déjà été reçue : rien n’a été retiré en double.');
				$this->app->redirect($previous['redirect']);
				return;
			}
			if (!array_key_exists($values['motif'], $motifs)) {
				$values['motif'] = 'vente';
			}
			if ($values['id_produit'] === '') {
				$errors[] = 'Le produit est requis.';
			}
			$productId = ctype_digit($values['id_produit']) ? (int) $values['id_produit'] : 0;
			if ($productId < 1) {
				$errors[] = 'Le produit sélectionné est invalide.';
			}
			$q = ctype_digit($values['quantite']) ? (int) $values['quantite'] : 0;
			if ($q <= 0) {
				$errors[] = 'La quantité doit être supérieure à 0.';
			}
			if (empty($errors) && $values['id_produit'] !== '') {
				// Règle critique : vérifier le stock disponible via v_stock_actuel dans une transaction
				$db = $this->db();
				$db->beginTransaction();
				try {
					$stockStmt = $db->prepare('
						SELECT v.stock_actuel
						FROM v_stock_actuel v
						JOIN produit p ON p.id = v.id_produit
						WHERE v.id_produit = ? AND p.actif = 1 AND p.deleted_at IS NULL');
					$stockStmt->execute([$productId]);
					$row = $stockStmt->fetch();
					if (!$row) {
						$db->rollBack();
						$errors[] = 'Le produit sélectionné n’existe pas ou est inactif.';
					} else {
						$dispo = (int) $row['stock_actuel'];
						if ($dispo < $q) {
							$db->rollBack();
							$errors[] = 'Stock insuffisant : ' . $dispo . ' disponible(s).';
						} else {
							$typeStmt = $db->prepare('SELECT id FROM typemouvement WHERE code = ? LIMIT 1');
							$typeStmt->execute(['sortie']);
							$typeId = (int) $typeStmt->fetchColumn();
							$db->prepare('INSERT INTO mouvement_stock (id_produit, id_type_mouvement, quantite, prix_unitaire, id_fournisseur, motif, date_mouvement, id_utilisateur)
								VALUES (?, ?, ?, NULL, NULL, ?, CURRENT_TIMESTAMP, ?)')
								->execute([$productId, $typeId, $q, $values['motif'], $this->userId()]);
							$message = 'Sortie de stock enregistrée (quantité : ' . $q . ').';
							Idempotency::remember($db, $idempotencyKey, $this->userId(), '/sorties', '/sorties', $message);
							$db->commit();
							$this->flash('success', $message);
							$this->app->redirect('/sorties');
							return;
						}
					}
				} catch (\Throwable $e) {
					if ($db->inTransaction()) {
						$db->rollBack();
					}
					// Deux envois simultanés avec la même clé : le second a été annulé.
					$previous = Idempotency::previous($db, $idempotencyKey, $this->userId(), '/sorties');
					if ($previous !== null) {
						$this->flash('success', $previous['message'] . ' Cette demande avait déjà été reçue : rien n’a été retiré en double.');
						$this->app->redirect($previous['redirect']);
						return;
					}
					error_log('Stock exit failed: ' . $e->getMessage());
					$errors[] = 'Impossible d’enregistrer la sortie de stock. Vérifiez les données et réessayez.';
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
			'csrf_token' => Csrf::token(),
			'breadcrumb' => [
				['url' => '/', 'label' => 'Tableau de bord'],
				['label' => 'Sorties de stock'],
			],
		]);
	}
}
