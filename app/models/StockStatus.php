<?php

declare(strict_types=1);

namespace app\models;

/**
 * Définition unique du statut de stock d'un produit, partagée par la page
 * /stock et par les alertes du tableau de bord : le nombre affiché par une
 * alerte est ainsi toujours égal au nombre de lignes de la liste filtrée.
 *
 * - Rupture   : stock actuel <= 0
 * - En alerte : 0 < stock actuel <= seuil d'alerte du produit (produit.seuil_alerte)
 * - Disponible: au-dessus du seuil
 */
final class StockStatus
{
    public const RUPTURE = 'Rupture';
    public const LOW = 'En alerte';
    public const AVAILABLE = 'Disponible';

    /** Une ligne par produit actif et non supprimé, avec son statut calculé en SQL. */
    public const QUERY = "
        SELECT p.id AS id_produit, p.reference, p.nom AS nom_produit, c.nom AS categorie,
               p.seuil_alerte, COALESCE(v.stock_actuel, 0) AS stock_actuel,
               CASE WHEN COALESCE(v.stock_actuel, 0) <= 0 THEN 'Rupture'
                    WHEN COALESCE(v.stock_actuel, 0) <= p.seuil_alerte THEN 'En alerte'
                    ELSE 'Disponible' END AS statut
        FROM produit p
        LEFT JOIN categorie c ON c.id = p.id_categorie
        LEFT JOIN v_stock_actuel v ON v.id_produit = p.id
        WHERE p.actif = 1 AND p.deleted_at IS NULL";
}
