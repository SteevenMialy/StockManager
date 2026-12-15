<?php

declare(strict_types=1);

namespace app\controllers\api\v1;

use app\models\Product;
use app\Utils\Reponse;
use flight\Engine;

final class ProduitControllerV1
{
    private Product $products;

    public function __construct(private Engine $app)
    {
        $this->products = new Product($app->db());
    }

    public function lister(): void
    {
        $total = $this->products->count();
        $rows = $total > 0
            ? $this->products->paginate('', 0, 'nom', 'ASC', $total, 0)
            : [];
        Reponse::ok(array_map([ProduitPresenterV1::class, 'presenter'], $rows));
    }

    public function lire(string $id): void
    {
        $produit = $this->products->findById((int) $id);
        if ($produit === null) {
            Reponse::erreur('Produit introuvable', 404);
            return;
        }
        Reponse::ok(ProduitPresenterV1::presenter($produit));
    }

    public function creer(): void
    {
        $data = $this->decodeBody();
        if ($data === null) {
            return;
        }
        $normalized = $this->validateData($data, null);
        if ($normalized === null) {
            return;
        }
        $id = $this->products->create($normalized);
        $this->app->response()->header('Location', '/api/v1/produits/' . $id);
        Reponse::ok(ProduitPresenterV1::presenter($this->products->findById($id)), 201);
    }

    public function modifier(string $id): void
    {
        $productId = (int) $id;
        if ($this->products->findById($productId) === null) {
            Reponse::erreur('Produit introuvable', 404);
            return;
        }
        $data = $this->decodeBody();
        if ($data === null) {
            return;
        }
        $normalized = $this->validateData($data, $productId);
        if ($normalized === null) {
            return;
        }
        $this->products->update($productId, $normalized);
        Reponse::ok(ProduitPresenterV1::presenter($this->products->findById($productId)), 200);
    }

    public function supprimer(string $id): void
    {
        $productId = (int) $id;
        if ($this->products->findById($productId) === null) {
            Reponse::erreur('Produit introuvable', 404);
            return;
        }
        if ($this->products->movementCount($productId) > 0) {
            Reponse::erreur('Suppression impossible : ce produit possède des mouvements de stock.', 409);
            return;
        }
        $this->products->delete($productId);
        $this->app->response()->clearBody()->status(204);
    }

    private function decodeBody(): ?array
    {
        $data = json_decode((string) $this->app->request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        return $data;
    }

    private function validateData(array $data, ?int $idExclusion): ?array
    {
        $errors = $this->products->valider($data, $idExclusion);
        if ($errors !== []) {
            $field = array_key_first($errors);
            Reponse::erreur($field . ' : ' . $errors[$field], 400);
            return null;
        }
        return [
            'reference' => trim((string) $data['reference']),
            'nom' => trim((string) $data['nom']),
            'description' => trim((string) ($data['description'] ?? '')),
            'id_categorie' => (int) $data['id_categorie'],
            'prix_achat' => (float) $data['prix_achat'],
            'prix_vente' => (float) $data['prix_vente'],
            'seuil_alerte' => (int) $data['seuil_alerte'],
        ];
    }
}
