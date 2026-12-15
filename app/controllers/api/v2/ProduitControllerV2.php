<?php

declare(strict_types=1);

namespace app\controllers\api\v2;

use app\models\Product;
use app\Utils\Reponse;
use flight\Engine;

final class ProduitControllerV2
{
    private Product $products;

    public function __construct(private Engine $app)
    {
        $this->products = new Product($app->db());
    }

    public function lister(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limite = min(100, max(1, (int) ($_GET['limite'] ?? 10)));
        $categorie = (int) ($_GET['categorie'] ?? 0);
        $offset = ($page - 1) * $limite;
        $total = $this->products->count('', $categorie);
        $rows = $total > 0 ? $this->products->paginate('', $categorie, 'nom', 'ASC', $limite, $offset) : [];
        Reponse::ok([
            'data' => array_map([ProduitPresenterV2::class, 'presenter'], $rows),
            'meta' => ['page' => $page, 'limite' => $limite, 'total' => $total],
        ]);
    }

    public function lire(string $id): void
    {
        $produit = $this->products->findById((int) $id);
        if ($produit === null) {
            Reponse::erreur(['code' => 'NOT_FOUND', 'message' => 'Produit introuvable', 'champs' => (object) []], 404);
            return;
        }
        Reponse::ok(ProduitPresenterV2::presenter($produit));
    }

    private function extract(array $data): array
    {
        $prixVente = $data['prix_vente'] ?? 0;
        if (is_array($prixVente)) {
            $prixVente = $prixVente['valeur'] ?? 0;
        }
        $prixAchat = $data['prix_achat'] ?? 0;
        if (is_array($prixAchat)) {
            $prixAchat = $prixAchat['valeur'] ?? 0;
        }
        return [
            'reference' => trim((string) ($data['reference'] ?? '')),
            'nom' => trim((string) ($data['nom'] ?? '')),
            'description' => trim((string) ($data['description'] ?? '')),
            'id_categorie' => ctype_digit((string) ($data['id_categorie'] ?? '')) ? (int) $data['id_categorie'] : 0,
            'prix_achat' => (float) $prixAchat,
            'prix_vente' => (float) $prixVente,
            'seuil_alerte' => (int) ($data['seuil_alerte'] ?? 0),
        ];
    }

    public function creer(): void
    {
        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur(['code' => 'VALIDATION', 'message' => 'Corps JSON invalide', 'champs' => (object) []], 400);
            return;
        }
        $flat = $this->extract($data);
        $errors = $this->products->valider($flat);
        if ($errors) {
            Reponse::erreur(['code' => 'VALIDATION', 'message' => array_values($errors)[0], 'champs' => $errors], 400);
            return;
        }
        $newId = $this->products->create($flat);
        $produit = $this->products->findById($newId);
        $this->app->response()->header('Location', '/api/v2/produits/' . $newId);
        Reponse::ok(ProduitPresenterV2::presenter($produit), 201);
    }

    public function modifier(string $id): void
    {
        $id = (int) $id;
        $produit = $this->products->findById($id);
        if ($produit === null) {
            Reponse::erreur(['code' => 'NOT_FOUND', 'message' => 'Produit introuvable', 'champs' => (object) []], 404);
            return;
        }
        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur(['code' => 'VALIDATION', 'message' => 'Corps JSON invalide', 'champs' => (object) []], 400);
            return;
        }
        $flat = $this->extract($data);
        $errors = $this->products->valider($flat, $id);
        if ($errors) {
            Reponse::erreur(['code' => 'VALIDATION', 'message' => array_values($errors)[0], 'champs' => $errors], 400);
            return;
        }
        $this->products->update($id, $flat);
        Reponse::ok(ProduitPresenterV2::presenter($this->products->findById($id)), 200);
    }

    public function supprimer(string $id): void
    {
        $id = (int) $id;
        $produit = $this->products->findById($id);
        if ($produit === null) {
            Reponse::erreur(['code' => 'NOT_FOUND', 'message' => 'Produit introuvable', 'champs' => (object) []], 404);
            return;
        }
        if (!$this->products->delete($id)) {
            Reponse::erreur(['code' => 'CONFLICT', 'message' => 'Ce produit possède des mouvements de stock.', 'champs' => (object) []], 409);
            return;
        }
        $this->app->response()->status(204);
    }
}