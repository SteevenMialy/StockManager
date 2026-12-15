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
}
