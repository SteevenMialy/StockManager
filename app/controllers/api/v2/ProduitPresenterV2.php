<?php

declare(strict_types=1);

namespace app\controllers\api\v2;

final class ProduitPresenterV2
{
    public static function presenter(array $p): array
    {
        return [
            'id' => (int) ($p['id_produit'] ?? $p['id']),
            'reference' => $p['reference'],
            'nom' => $p['nom'],
            'description' => $p['description'] ?? null,
            'id_categorie' => (int) $p['id_categorie'],
            'prix_achat' => $p['prix_achat'] + 0,
            'prix_vente' => [
                'valeur' => $p['prix_vente'] + 0,
                'devise' => 'MGA',
            ],
            'seuil_alerte' => $p['seuil_alerte'] + 0,
            'categorie' => $p['categorie'] ?? null,
            'stock_actuel' => ($p['stock_actuel'] ?? 0) + 0,
            'statut' => $p['statut'] ?? null,
            'date_creation' => $p['created_at'] ?? $p['date_creation'] ?? null,
        ];
    }

    public static function liste(array $rows, int $page, int $limite, int $total): array
    {
        return [
            'data' => array_map([self::class, 'presenter'], $rows),
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $total,
            ],
        ];
    }
}
