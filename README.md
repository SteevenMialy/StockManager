# StockManager

Application web de gestion de stock réalisée avec FlightPHP, PHP et SQLite.

## Prérequis

- PHP 8.0 ou supérieur avec `pdo_sqlite` et `sqlite3`.
- Composer.

## Installation et lancement

```bash
composer install
php database/init.php
php database/seed.php
composer start
```

Puis ouvrir [http://localhost:8000/login](http://localhost:8000/login).

`database/seed.php` peut être relancé : il remplace uniquement les mouvements marqués `[DEMO]` et conserve les autres données.

## Comptes de démonstration

Tous les comptes utilisent temporairement le mot de passe `ChangeMe123!`.

| Rôle | E-mail |
|---|---|
| Administrateur | `admin@stockmanager.local` |
| Gestionnaire | `manager@stockmanager.local` |
| Utilisateur | `user@stockmanager.local` |

Le visiteur est le rôle attribué aux clients inscrits. La boutique reste consultable sans compte ; un compte visiteur est nécessaire pour commander. Le sélecteur de la page de connexion permet de remplir automatiquement les comptes employés de démonstration.

## Rôles

- **Visiteur (client)** : consultation de la boutique, passage de commandes et suivi/annulation de ses commandes.
- **Inscription publique** : création d’un compte actif avec le rôle `visiteur` ; seul un administrateur peut attribuer un rôle employé ou gestionnaire.
- **Utilisateur** : consultation du stock, des produits et fournisseurs, enregistrement des sorties et consultation de ses propres mouvements.
- **Gestionnaire** : droits utilisateur, gestion des produits et fournisseurs, enregistrement et consultation des entrées, et consultation de tous les mouvements.
- **Administrateur** : tous les droits, dont la gestion des catégories et utilisateurs, ainsi que la suppression des produits et fournisseurs.

Les modifications de produits et fournisseurs, ainsi que les entrées de stock, sont réservées aux gestionnaires et administrateurs. Les suppressions et la gestion des rôles sont réservées aux administrateurs. Les droits sont vérifiés côté serveur par les middlewares FlightPHP ; les menus et boutons sont adaptés au rôle.

## Boutique et commandes

- Le catalogue public affiche uniquement les produits actifs avec du stock disponible.
- Les clients inscrits peuvent commander avec paiement à la livraison ; le stock est réservé à la création de la commande et libéré en cas d’annulation autorisée.
- Les commandes suivent les statuts nouvelle, confirmée, en préparation, expédiée, livrée ou annulée. Les clients peuvent annuler les commandes nouvelles ou confirmées.
- Les gestionnaires et administrateurs consultent les commandes et en font évoluer le statut depuis l’écran « Commandes ».
- Pour une base SQLite existante, appliquer une seule fois `php database/migrate_visitor_orders.php`. Le script préserve les utilisateurs existants et crée les tables de commande.

## Listes et pagination

Les listes de produits, fournisseurs, catégories, mouvements, comptes, entrées de stock, commandes, catalogue client et état du stock sont paginées pour limiter le nombre de lignes chargées à chaque page. Les historiques d’un produit et d’un fournisseur le sont aussi. Les filtres et tris restent appliqués lors du changement de page.

## Fonctionnalités réalisées par Steeven

- Authentification avec `password_hash()` et `password_verify()`.
- Sessions sécurisées, CSRF et limitation des tentatives de connexion.
- Middleware d'authentification et d'autorisation.
- Navigation AdminLTE responsive.
- CRUD des catégories avec recherche, pagination et validation serveur.
- Dashboard avec alertes, périodes et graphique entrées/sorties ; les indicateurs de mouvements des utilisateurs sont limités à leurs opérations, et la valeur du stock est réservée aux gestionnaires et administrateurs.
- Profil et changement de mot de passe avec vérification de l'ancien.
- Historique des mouvements avec filtres, pagination et tri.
- Page 404 et page 403.

## Gestion du stock

- CRUD des fournisseurs avec recherche, tri, fiche détaillée et historique des entrées associées.
- CRUD des produits avec recherche, filtre par catégorie, pagination, détails et alertes de seuil.
- Enregistrement des entrées et sorties, avec contrôle du stock disponible avant une sortie.
- Vue du stock courant avec filtres par statut et tri.
- Les données de ces écrans utilisent le schéma SQLite de `database/schema.sql`.

## Structure utile

```text
app/
  config/          Configuration, services et routes FlightPHP
  controllers/     Contrôleurs HTTP
  middlewares/     Authentification et autorisation
  models/          Accès aux données SQLite
  views/           Vues AdminLTE
database/
  schema.sql       Schéma SQLite
  init.php         Création de la base
  seed.php         Comptes et données de démonstration
  migrate_roles.php Migration des rôles
  migrate_visitor_orders.php Migration des rôles et commandes client
public/
  assets/          CSS et JavaScript locaux
```

## Périmètre restant

La réinitialisation du mot de passe reste à confirmer selon la répartition du binôme. Les routes de gestion du stock sont disponibles après connexion et apparaissent selon le rôle.

## Sécurité

- Les mots de passe ne sont jamais stockés en clair.
- Les requêtes métier utilisent PDO et des requêtes préparées.
- Les données affichées dans les vues sont échappées avec `htmlspecialchars()`.
- Les formulaires de modification utilisent un token CSRF.
- Les actions réservées à l'administrateur sont protégées côté serveur.
