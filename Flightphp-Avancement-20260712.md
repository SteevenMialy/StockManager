# Suivi d'avancement du binôme

> Document mis à jour le 08/12/2026 à partir de l'état réel du dépôt Git.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | SteevenMialy |
| ETU 1 | ETU004112 |
| Membre 2 (nom, prénom) | houssie |
| ETU 2 | ETU004179 |
| Contexte choisi | Gestion de stock / papeterie |
| Nom du projet | StockManager |
| Adresse du dépôt Git | https://github.com/SteevenMialy/StockManager |

**Légende :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé | 07/12/2026 |
| 2 | Environnement installé | Terminé | 07/12/2026 |
| 3 | Premier « Hello » avec Flight | Terminé | 07/12/2026 |
| 4 | Cahier des charges et note de recherche | En cours | 08/12/2026 |
| 5 | Modèle de données et base SQLite | Terminé | 06/12/2026 |
| 6 | Première entité de bout en bout | Terminé | 07/12/2026 |
| 7 | Authentification et rôles | En cours | 08/12/2026 |
| 8 | Maquettes et retours visuels | En cours | 08/12/2026 |
| 9 | Jalon de fin de séance | En cours | — |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé
- [x] `.gitignore` configuré pour les fichiers locaux, `vendor/` et SQLite
- [x] Répartition définie entre Steeven et Houssena
- [x] Partie Houssena fusionnée dans la branche commune

**Répartition actuelle :** Steeven a réalisé le socle SQLite, l'authentification, les rôles, les catégories, le dashboard, le profil et l'historique des mouvements. Houssena a réalisé les fournisseurs, produits, entrées, sorties et l'état du stock.

**Difficulté rencontrée :** la fusion a créé des conflits dans les routes, les services SQLite, l'authentification et les vues. Ils ont été résolus dans le commit `baa5419`.

---

## Étape 2 : Environnement

- [x] PHP 8.3.32 installé
- [x] Composer 2.10.3 installé
- [x] Extensions `pdo_sqlite` et `sqlite3` vérifiées
- [x] Environnement identique confirmé chez les deux membres

**Lancement :**

```bash
composer install
php database/init.php
php database/seed.php
composer start
```

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Routes principales fonctionnelles
- [x] Organisation des dossiers comprise : `app/config`, `controllers`, `models`, `middlewares`, `views`, `database` et `public`

**Chemin d'une requête :** le navigateur appelle `public/index.php`, le bootstrap initialise FlightPHP, les services et la base SQLite, puis le routeur appelle le contrôleur et renvoie une vue ou une redirection.

---

## Étape 4 : Cahier des charges et droits

- [x] Cahier des charges lu
- [x] Quatre rôles prévus dans la base : visiteur, utilisateur, gestionnaire et administrateur
- [x] Middleware d'authentification présent
- [x] Middleware administrateur présent
- [x] Vérification complète des droits sur chaque fonctionnalité Houssena

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Connexion | Oui | Oui | Oui | Oui |
| Dashboard | Non | Oui | Oui | Oui |
| Voir ses mouvements | Non | Oui | Oui | Oui |
| Voir tous les mouvements | Non | Non | Oui | Oui |
| Gérer les catégories | Non | Non | Non | Oui |
| Gérer les produits/fournisseurs | Non | À vérifier | À vérifier | À vérifier |

---

## Étape 5 : Modèle de données et base SQLite

- [x] `database/schema.sql` écrit
- [x] `database/seed.sql` présent
- [x] `database/init.php` recrée la base
- [x] `database/seed.php` ajoute les comptes et données de démonstration
- [x] Connexion PDO SQLite fonctionnelle dans `app/config/services.php`
- [x] Clés étrangères activées avec `PRAGMA foreign_keys = ON`
- [ ] Schéma relationnel dessiné et ajouté au dépôt

**Entités principales :** `utilisateur`, `categorie`, `fournisseur`, `produit`, `typemouvement` et `mouvement_stock`. Le rôle accepte `utilisateur`, `gestionnaire` ou `admin`. Les mouvements servent à calculer le stock actuel dans la vue `v_stock_actuel`.

---

## Étape 6 : Première entité de bout en bout

La première entité développée est la catégorie, à la place des clients prévus dans le sujet.

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Liste | [x] | 06/12/2026 | Steeven |
| Pagination et recherche | [x] | 07/12/2026 | Steeven |
| Page 404 | [x] | 06/12/2026 | Steeven |
| Création avec validation serveur | [x] | 07/12/2026 | Steeven |
| Modification | [x] | 07/12/2026 | Steeven |
| Suppression avec confirmation | [x] | 07/12/2026 | Steeven |

La suppression est réservée à l'administrateur et les formulaires utilisent une protection CSRF.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Inscription | [ ] | — | Houssena / à intégrer |
| Connexion avec mot de passe haché | [x] | 06/12/2026 | Steeven |
| Déconnexion | [x] | 06/12/2026 | Steeven |
| Comptes admin, gestionnaire et utilisateur | [x] | 08/12/2026 | Steeven |
| Protection des pages connectées | [x] | 08/12/2026 | Steeven |
| Contrôle des droits sur chaque route | [ ] | — | À compléter pour toutes les routes |

**Comptes de démonstration :** les trois comptes utilisent temporairement le mot de passe `ChangeMe123!`.

**Test réalisé :** un visiteur est redirigé vers `/login`, et un utilisateur non administrateur reçoit un refus sur les actions de gestion des catégories.

---

## Étape 8 : Maquettes et retours visuels

- [x] Interface responsive intégrée avec Bootstrap/AdminLTE
- [x] Page de connexion avec sélection des comptes de démonstration
- [x] Dashboard, catégories, profil, mouvements et pages 403/404 intégrés
- [x] Messages de succès et d'erreur présents
- [x] États de liste vide prévus
- [ ] Indicateur de chargement sur les traitements longs
- [ ] Test d'accessibilité avec un outil

---

## Étape 9 : Fonctionnalités intégrées après fusion

- [x] Gestion des fournisseurs
- [x] Gestion des produits
- [x] Enregistrement des entrées de stock
- [x] Enregistrement des sorties de stock
- [x] Consultation de l'état du stock
- [x] Routes et contrôleurs Houssena présents dans la branche commune
- [x] Tester manuellement chaque écran après fusion avec les données SQLite

**Routes à tester :** `/fournisseurs`, `/produits`, `/entrees`, `/sorties` et `/stock`.

---

## Étape 10 : Jalon de fin de séance

- [x] Dépôt synchronisé et commit de fusion réalisé
- [x] `README` à jour avec installation, lancement et comptes de démonstration
- [x] `schema.sql`, `seed.sql`, `init.php` et `seed.php` présents
- [x] Modèles, contrôleurs et vues des deux membres présents
- [ ] Dépôt entièrement propre : les documents de travail locaux restent non suivis
- [ ] Tester les routes Houssena et compléter les droits par rôle

**Dernier commit :** `baa5419 fix: synchroniser les branches et corriger la connexion SQLite`

---

## Journal de séance

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 04/12/2026 | À préciser | Initialisation du dépôt et todo-list | Développer les fonctionnalités | Aucun |
| 06/12/2026 | À préciser | SQLite, authentification, rôles, catégories, dashboard, profil et mouvements | Intégrer la partie Houssena | Aucun |
| 07/12/2026 | À préciser | Développement des fonctionnalités de stock et documentation | Résoudre les conflits de fusion | Aucun |
| 08/12/2026 | À préciser | Fusion des branches, correction SQLite, test HTTP et synchronisation Git | Tests finaux et droits détaillés | Aucun blocage technique connu |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Steeven (ETU004112) | SQLite, configuration PDO, authentification, sessions, CSRF, middlewares, catégories, dashboard, profil, mouvements, interface et synchronisation |
| Houssena (ETU004179) | Fournisseurs, produits, entrées, sorties et état du stock |

---

## Usage de l'IA

| Étape | Demande résumée | Vérification effectuée | Résultat |
|---|---|---|---|
| Synchronisation Git | Résoudre les conflits entre les branches | Recherche des marqueurs de conflit, `php -l`, test HTTP `/login` | Merge corrigé et commit `baa5419` |
| SQLite et connexion | Corriger l'erreur de configuration `host` | Vérification de `services.php` et lancement de `/login` | Connexion SQLite fonctionnelle |


**Notion comprise :** une route FlightPHP reçoit une requête, le middleware vérifie la session et le rôle, le contrôleur valide les données et le modèle utilise PDO pour communiquer avec SQLite.

---

## Bilan du binôme

**Points réussis :** socle FlightPHP, base SQLite, authentification, rôles de base, interface AdminLTE, catégories, dashboard, profil, historique des mouvements et intégration des fonctionnalités d'Houssena.

**Difficultés principales :** conflits Git, harmonisation des sessions et des routes, et vérification de la compatibilité des fonctionnalités de stock avec le schéma SQLite.

**Reste à faire :** inscription, gestion des clients si elle est demandée, vérification précise des droits par rôle, suppression logique, tests finaux et démonstration complète.

**Points à reprendre avec l'enseignant :** périmètre exact des clients et des commandes, droits du gestionnaire sur les produits et mouvements, et stratégie de suppression des données liées.
