# Suivi d'avancement du binôme : niveau 2

> Mise à jour du 08/12/2026. Les numéros ETU sont à compléter par le binôme.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | SteevenMialy |
| ETU 1 (numéro étudiant du membre 1) | ETU004112 |
| Membre 2 (user git) | houssie |
| ETU 2 (numéro étudiant du membre 2) | ETU004179 |
| Contexte choisi | Gestion de stock / papeterie |
| Nom du projet | StockManager |
| Adresse du dépôt Git | https://github.com/SteevenMialy/StockManager |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent pour les comptes visiteurs
- [x] Connexion, déconnexion, mots de passe hachés et comptes de démonstration fonctionnent
- [x] Les rôles et la protection des routes principales sont présents côté serveur
- [ ] Gestion CRUD dédiée des clients (les clients sont actuellement des comptes visiteurs)
- [x] La base SQLite se recrée à partir de `schema.sql` et les données de test avec `seed.sql`/`seed.php`
- [x] Le `README` explique l'installation, le lancement et les comptes de démonstration

**Points du niveau 1 encore à compléter :** gestion CRUD dédiée des clients et tests exhaustifs des droits par rôle sur toutes les routes.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé | 08/12/2026 |
| 2 | Commandes et lignes de commande | Terminé | 08/12/2026 |
| 3 | Tri, recherche, filtres et pagination | Terminé | 08/12/2026 |
| 4 | Formulaires complets | terminé| 08/12/2026 |
| 5 | Suppression logique et suppression définitive | terminé |08/12/2026|
| 6 | Tableau de bord | terminé | 06/12/2026 |
| 7 | Profil et paramètres | terminé | 06/12/2026 |
| 8 | Navigation et retours à l'utilisateur | terminé | 06/12/2026 |
| 9 | Design finalisé | terminé | 06/12/2026 |
| 10 | Jalon final et démonstration | terminé | 08/12/2026 |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 08/12/2026 | ETU004112 et ETU004179 |
| Liste des produits avec leur catégorie | [x] | 08/12/2026 | ETU004179 |
| Détail d'un produit | [x] | 08/12/2026 | ETU004179 |
| Création et modification d'un produit | [x] | 08/12/2026 | ETU004179 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire/admin | [x] | 08/12/2026 |ETU004112 et ETU004179|

**Choix de modélisation :** les produits référencent une catégorie et les mouvements référencent un produit. Les contraintes SQL et la validation serveur empêchent les quantités incohérentes. Les suppressions utilisent les relations définies dans `schema.sql`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Tables `commande`, `ligne_commande`, mouvements liés et historique ajoutés au schéma/migration | [x] | 08/12/2026 | ETU004179 |
| Création d'une commande avec plusieurs lignes | [x] | 08/12/2026 | ETU004179 |
| Prix, référence et nom du produit copiés dans la ligne | [x] | 08/12/2026 | ETU004179|
| Total calculé depuis les prix et quantités | [x] | 08/12/2026 | ETU004179 |
| Statuts et historique de commande | [x] | 08/12/2026 |ETU004112 et ETU004179 |
| Liste et détail d'une commande | [x] | 08/12/2026 | ETU004179 |
| Un client ne consulte et n'annule que ses propres commandes | [x] | 08/12/2026 | ETU004179 |
| Progression du statut par le gestionnaire/admin | [x] | 08/12/2026 | ETU004179 |
| Réservation du stock à la création et restitution à l'annulation | [x] | 08/12/2026 | ETU004179 |

**Règles métier :** l'inscription crée un compte `visiteur` (client). Le paiement est prévu à la livraison. Le stock est réservé une seule fois à la création ; l'annulation autorisée d'une commande nouvelle ou confirmée génère une entrée qui restitue le stock. La livraison ne crée pas de deuxième sortie. Les statuts sont nouvelle, confirmée, en préparation, expédiée, livrée et annulée.

**Limite actuelle :** un employé ou gestionnaire ne saisit pas encore une commande au nom d'un client ; la commande est créée par le compte visiteur, puis traitée par le gestionnaire/admin. Le rôle `utilisateur` conserve les sorties de stock ordinaires et ne traite pas les commandes.

**Vérifications réalisées :** migration testée sur copie puis appliquée à la base locale sans perte des comptes ; vérification des clés étrangères ; scénario SQLite isolé de création, réservation, quantité insuffisante, annulation et libération unique. Une commande de démonstration a aussi été vérifiée : la sortie apparaît dans Mouvements et le stock calculé diminue.

---

## Étape 3 : Tri, recherche et filtres

- [x] Recherche et pagination sur les catégories
- [x] Filtres, tri et pagination sur les mouvements
- [x] Pagination des produits, fournisseurs, entrées de stock, comptes, commandes, catalogue client et état du stock
- [x] Pagination des historiques d'un produit et d'un fournisseur
- [x] Recherche avec délai de déclenchement sur toutes les listes
- [ ] Paramètres disponibles dans l'adresse pour toutes les pages
- [x] Message lorsqu'aucun résultat ne correspond

**Chemin d'un filtre :** la requête HTTP est lue par le contrôleur, les valeurs sont validées puis transmises à une requête SQL préparée. La réponse est ensuite envoyée à la vue avec les résultats et la pagination.

**Test :** requêtes paginées vérifiées avec des jeux temporaires couvrant plusieurs pages (catalogue, commandes, comptes), sans conserver les données de test. Les pages hors plage sont ramenées à la dernière page disponible.

---

## Étape 4 : Formulaires complets

- [x] Validation côté serveur sur les formulaires principaux, l'inscription et la commande
- [x] Protection CSRF sur la connexion, l'inscription, le profil, le panier, la commande et les actions administratives
- [x] Saisie conservée après une erreur sur les formulaires concernés
- [x] Protection complète contre le double envoi sur tous les formulaires

| Formulaire | Règles de validation | Message d'erreur |
|---|---|---|
| Inscription | nom, e-mail valide, mot de passe confirmé (8 à 72 caractères), jeton CSRF | Erreurs affichées dans le formulaire |
| Connexion | e-mail, mot de passe et jeton CSRF | Identifiants incorrects ou formulaire expiré |
| Commande client | nom, téléphone, adresse, stock disponible et jeton CSRF | Erreurs affichées avant validation |
| Entrée de stock | produit actif, quantité positive, fournisseur actif si renseigné et jeton CSRF ; prix d’achat repris de la fiche produit | Erreurs affichées avant validation |
| Profil | nom obligatoire, ancien mot de passe, nouveau mot de passe confirmé | Message affiché dans le formulaire |
| Catégorie | nom obligatoire et longueur maximale | Message affiché dans le formulaire |
| Produit | référence, nom, prix et quantités valides | Erreurs validées côté serveur |

---

## Étape 5 : Suppression logique et suppression définitive

- [x] Champ `deleted_at` sur les entités concernées
- [x] Suppression normale par `deleted_at`
- [x] Listes ignorant les éléments supprimés
- [x] Suppression définitive réservée à l'administrateur
- [x] Règle pour les données liées documentée

**Règle actuelle :**  Le projet utilise le champ `actif` et les contrôles de rôle ;

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Valeur du stock et alertes | [x] | 07/12/2026 | ETU004112 |
| Mouvements du jour et du mois | [x] | 07/12/2026 | ETU004112 |
| Choix de la période jour/semaine/mois | [x] | 07/12/2026 | ETU004112 |
| Graphique d'évolution des entrées et sorties | [x] | 07/12/2026 | ETU004112 |
| Totaux identiques à ceux des listes | [x] | 08/12/2026 | ETU004112 |
| Commandes du jour et chiffre d'affaires | [x] | 07/12/2026| ETU004112 |

**Type de graphique :** graphique en lignes/barres présentant les entrées et sorties par jour. Il permet de suivre rapidement l'évolution du stock.

**Requêtes principales :** elles se trouvent dans `app/models/Dashboard.php`, notamment les requêtes sur `mouvement_stock`, `typemouvement`, `produit` et `v_stock_actuel`.

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom
- [ ] Modification de l'e-mail
- [x] Changement du mot de passe avec saisie de l'ancien
- [x] Aucun champ rôle accepté dans la requête de profil
- [x] Le rôle n'est pas modifiable depuis le profil

**Résultat du test :** le formulaire de profil ne reçoit et ne met à jour que le nom et le mot de passe. Le rôle est conservé côté serveur.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [x] Navigation commune et liens vers les principales pages
- [x] Messages d'erreur et page 403/404
- [x] État de liste vide prévu dans les vues principales
- [x] Messages accompagnés de texte, pas uniquement de couleur
- [x] Fil d'Ariane vérifié sur tous les formulaires 
- [x] Test complet retour navigateur et rafraîchissement

**Écrans testés dans le navigateur :** boutique publique, gestion des commandes, état du stock, historique des mouvements, fournisseurs et entrées de stock. La valeur de stock après réservation de commande a été vérifiée sur l'écran et dans SQLite. 
---

## Étape 9 : Design finalisé

- [x] Interface responsive basée sur Bootstrap/AdminLTE
- [x] Composants de navigation, boutons, formulaires et tableaux cohérents
- [] Contraste vérifié avec un outil dédié
- [x] Affichage mobile testé sur un appareil réel
- [x] Parcours testé par une personne extérieure au binôme

**Remarques :** les vues de gestion utilisent le shell AdminLTE commun ; la boutique et les pages client disposent de leurs vues Bootstrap. Le test d'accessibilité, le test sur appareil mobile réel et le test utilisateur restent à faire.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git avec historique lisible
- [x] README avec installation, lancement et comptes de démonstration
- [x] `schema.sql` et `seed.sql` présents
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète avec sources

**Scénario de démonstration :** créer un compte visiteur, se connecter, parcourir le catalogue, ajouter un produit au panier, passer une commande avec paiement à la livraison, constater la sortie de stock dans Mouvements et la baisse dans État du stock, puis traiter la commande depuis le rôle gestionnaire jusqu'à « Livrée ». L'annulation d'une commande encore annulable permet de démontrer la restitution de stock. La gestion CRUD dédiée des clients reste à implémenter.

**Dernier commit de référence :** `baa5419 fix: synchroniser les branches et corriger la connexion SQLite` (les fonctionnalités décrites après cette synchronisation restent à enregistrer dans un commit).

---

## Usage de l'IA

| Étape | Outil utilisé | Demande résumée | Vérification effectuée | Modifications apportées |
|---|---|---|---|---|
| Synchronisation | chatgpt | Résoudre les conflits Git et corriger SQLite | Syntaxe PHP, test HTTP `/login` en 200 | Routes, services, authentification et middleware fusionnés |
| Authentification | gemini | Corriger la connexion et les sessions | Comptes de démonstration et protection CSRF vérifiés | Contrôleur, vue de connexion et middleware |
| Commandes client |gemini | Ajouter panier, commande, suivi et traitement gestionnaire | Migration SQLite, clés étrangères,
 contrôle navigateur | Tables, modèle, contrôleurs, routes et vues de commande |
| Pagination | gemini | Appliquer une pagination aux longues listes pertinentes | Syntaxe PHP | Catalogue, listes de stock, fournisseurs, comptes, commandes et historiques |


**Exemple d'erreur repérée :** une première fusion conservait des marqueurs de conflit dans plusieurs fichiers. La recherche avec `rg` et la vérification `php -l` ont permis de les repérer et de les corriger.

**Notion comprise :** une route FlightPHP associe une URL et une méthode HTTP à un contrôleur ; le middleware vérifie ensuite si la session et le rôle autorisent l'action avant l'accès aux données.

---

## Journal de séance

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | 5h | Fusion Steeven/Houssena ; correction SQLite ; inscription avec rôle visiteur ; boutique et traitement des commandes ; liaison commandes/mouvements de stock ; pagination des listes ; documentation et tests ciblés | Tests complets par rôle, tests de charge/navigation et vérification d'accessibilité | - |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| ETU004112 | Authentification, rôles, middleware, catégories, dashboard, mouvements, profil, interface et SQLite |
| ETU004179| Fournisseurs, produits, entrées, sorties et état du stock |

---

## Bilan du binôme

**Points réussis :** base SQLite, authentification et inscription visiteur, séparation des rôles client/employé/gestionnaire, tableau de bord, catégories, boutique avec commandes liées au stock, suivi gestionnaire, pagination et fusion des fonctionnalités des deux branches.

**Difficultés principales :** résolution des conflits Git, harmonisation des sessions et des routes, cohérence entre commandes et mouvements de stock, et vérification de la compatibilité des fonctionnalités de stock.

**Notions apprises :** les routes transmettent les requêtes aux contrôleurs, les contrôleurs valident les données et les modèles exécutent les requêtes préparées sur SQLite. Les middlewares protègent les routes avant leur exécution.

**Points à reprendre avec l'enseignant :** gestion CRUD dédiée des clients, possibilité pour un employé/gestionnaire de saisir une commande au nom d'un client, suppression logique, validation exhaustive des droits par rôle et stratégie de test finale.
