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

    public function creer(): void
    {
        $body = $this->app->request()->getBody();
        $data = json_decode($body, true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        $errors = $this->products->valider($data);
        if ($errors) {
            Reponse::erreur(array_values($errors)[0], 400);
            return;
        }
        $categoryId = ctype_digit((string) ($data['id_categorie'] ?? '')) ? (int) $data['id_categorie'] : 0;
        $newId = $this->products->create([
            'reference' => trim((string) $data['reference']),
            'nom' => trim((string) $data['nom']),
            'description' => trim((string) ($data['description'] ?? '')),
            'id_categorie' => $categoryId,
            'prix_achat' => (float) $data['prix_achat'],
            'prix_vente' => (float) $data['prix_vente'],
            'seuil_alerte' => (int) $data['seuil_alerte'],
        ]);
        $produit = $this->products->findById($newId);
        $this->app->response()->header('Location', '/api/v1/produits/' . $newId);
        Reponse::ok(ProduitPresenterV1::presenter($produit), 201);
    }

    public function modifier(string $id): void
    {
        $id = (int) $id;
        $produit = $this->products->findById($id);
        if ($produit === null) {
            Reponse::erreur('Produit introuvable', 404);
            return;
        }
        $body = $this->app->request()->getBody();
        $data = json_decode($body, true);
        if (!is_array($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        $errors = $this->products->valider($data, $id);
        if ($errors) {
            Reponse::erreur(array_values($errors)[0], 400);
            return;
        }
        $categoryId = ctype_digit((string) ($data['id_categorie'] ?? '')) ? (int) $data['id_categorie'] : 0;
        $this->products->update($id, [
            'reference' => trim((string) $data['reference']),
            'nom' => trim((string) $data['nom']),
            'description' => trim((string) ($data['description'] ?? '')),
            'id_categorie' => $categoryId,
            'prix_achat' => (float) $data['prix_achat'],
            'prix_vente' => (float) $data['prix_vente'],
            'seuil_alerte' => (int) $data['seuil_alerte'],
        ]);
        $updated = $this->products->findById($id);
        Reponse::ok(ProduitPresenterV1::presenter($updated), 200);
    }

    public function supprimer(string $id): void
    {
        $id = (int) $id;
        $produit = $this->products->findById($id);
        if ($produit === null) {
            Reponse::erreur('Produit introuvable', 404);
            return;
        }
        if (!$this->products->delete($id)) {
            Reponse::erreur('Ce produit possède des mouvements de stock.', 409);
            return;
        }
        $this->app->response()->status(204);
    }
}
