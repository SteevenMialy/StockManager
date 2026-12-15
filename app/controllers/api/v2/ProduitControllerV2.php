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
        $limite = (int) ($_GET['limite'] ?? 10);
        if ($limite < 1) {
            $limite = 10;
        }
        if ($limite > 100) {
            $limite = 100;
        }
        $categorie = max(0, (int) ($_GET['categorie'] ?? 0));

        $total = $this->products->count('', $categorie);
        $rows = $total > 0
            ? $this->products->paginate('', $categorie, 'nom', 'ASC', $limite, ($page - 1) * $limite)
            : [];
        Reponse::ok(ProduitPresenterV2::liste($rows, $page, $limite, $total));
    }

    public function lire(string $id): void
    {
        $produit = $this->products->findById((int) $id);
        if ($produit === null) {
            Reponse::erreurStructuree('NOT_FOUND', 'Produit introuvable', 404);
            return;
        }
        Reponse::ok(ProduitPresenterV2::presenter($produit));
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
        $this->app->response()->header('Location', '/api/v2/produits/' . $id);
        Reponse::ok(ProduitPresenterV2::presenter($this->products->findById($id)), 201);
    }

    public function modifier(string $id): void
    {
        $productId = (int) $id;
        if ($this->products->findById($productId) === null) {
            Reponse::erreurStructuree('NOT_FOUND', 'Produit introuvable', 404);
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
        Reponse::ok(ProduitPresenterV2::presenter($this->products->findById($productId)), 200);
    }

    public function supprimer(string $id): void
    {
        $productId = (int) $id;
        if ($this->products->findById($productId) === null) {
            Reponse::erreurStructuree('NOT_FOUND', 'Produit introuvable', 404);
            return;
        }
        if ($this->products->movementCount($productId) > 0) {
            Reponse::erreurStructuree('CONFLICT', 'Suppression impossible : ce produit possède des mouvements de stock.', 409);
            return;
        }
        $this->products->delete($productId);
        $this->app->response()->clearBody()->status(204);
    }

    private function decodeBody(): ?array
    {
        $data = json_decode((string) $this->app->request()->getBody(), true);
        if (!is_array($data)) {
            Reponse::erreurStructuree('VALIDATION', 'Corps JSON invalide', 400);
            return null;
        }
        return $data;
    }

    private function validateData(array $data, ?int $idExclusion): ?array
    {
        foreach (['prix_vente', 'prix_achat'] as $field) {
            if (isset($data[$field]) && is_array($data[$field])) {
                $data[$field] = $data[$field]['valeur'] ?? null;
            }
        }
        $errors = $this->products->valider($data, $idExclusion);
        if ($errors !== []) {
            Reponse::erreurStructuree('VALIDATION', array_values($errors)[0], 400, $errors);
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
