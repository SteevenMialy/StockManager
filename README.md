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

Le visiteur est une personne non connectée. Le sélecteur de la page de connexion permet de remplir automatiquement les comptes de démonstration.

## Rôles

- **Visiteur** : accès à la connexion uniquement.
- **Utilisateur** : consultation du dashboard et de ses propres mouvements, profil personnel.
- **Gestionnaire** : consultation du dashboard et de l'historique complet.
- **Administrateur** : gestion des catégories et accès aux actions d'administration.

Les droits sont toujours vérifiés côté serveur par les middlewares FlightPHP.

## Fonctionnalités réalisées par Steeven

- Authentification avec `password_hash()` et `password_verify()`.
- Sessions sécurisées, CSRF et limitation des tentatives de connexion.
- Middleware d'authentification et d'autorisation.
- Navigation AdminLTE responsive.
- CRUD des catégories avec recherche, pagination et validation serveur.
- Dashboard avec valeur du stock, alertes, périodes et graphique entrées/sorties.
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
public/
  assets/          CSS et JavaScript locaux
```

## Périmètre restant

L'inscription et la réinitialisation du mot de passe restent à confirmer selon la répartition du binôme. Les routes de gestion du stock sont disponibles après connexion et apparaissent dans le menu principal.

## Sécurité

- Les mots de passe ne sont jamais stockés en clair.
- Les requêtes métier utilisent PDO et des requêtes préparées.
- Les données affichées dans les vues sont échappées avec `htmlspecialchars()`.
- Les formulaires de modification utilisent un token CSRF.
- Les actions réservées à l'administrateur sont protégées côté serveur.
