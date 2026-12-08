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

- [ ] Inscription, connexion et déconnexion fonctionnent (l'inscription reste à intégrer)
- [x] Connexion, déconnexion, mots de passe hachés et comptes de démonstration fonctionnent
- [x] Les rôles et la protection des routes principales sont présents côté serveur
- [ ] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et les données de test avec `seed.sql`/`seed.php`
- [x] Le `README` explique l'installation, le lancement et les comptes de démonstration

**Points du niveau 1 encore fragiles :** inscription, gestion des clients et vérification complète des droits par rôle sur toutes les routes.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | En cours | 08/12/2026 |
| 2 | Commandes et lignes de commande | À faire | — |
| 3 | Tri, recherche et filtres | En cours | 08/12/2026 |
| 4 | Formulaires complets | En cours | 08/12/2026 |
| 5 | Suppression logique et suppression définitive | À faire | — |
| 6 | Tableau de bord | En cours | 08/12/2026 |
| 7 | Profil et paramètres | En cours | 08/12/2026 |
| 8 | Navigation et retours à l'utilisateur | En cours | 08/12/2026 |
| 9 | Design finalisé | En cours | 08/12/2026 |
| 10 | Jalon final et démonstration | À faire | — |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 08/12/2026 | Steeven et Houssena |
| Liste des produits avec leur catégorie | [x] | 08/12/2026 | Houssena |
| Détail d'un produit | [x] | 08/12/2026 | Houssena |
| Création et modification d'un produit | [x] | 08/12/2026 | Houssena |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [ ] | — | À vérifier |

**Choix de modélisation :** les produits référencent une catégorie et les mouvements référencent un produit. Les contraintes SQL et la validation serveur empêchent les quantités incohérentes. Les suppressions utilisent les relations définies dans `schema.sql`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [ ] | — | — |
| Création d'une commande avec plusieurs lignes | [ ] | — | — |
| Prix unitaire copié dans la ligne | [ ] | — | — |
| Total recalculé | [ ] | — | — |
| Statuts de commande | [ ] | — | — |
| Liste et détail d'une commande | [ ] | — | — |
| Un utilisateur ne modifie que ses propres commandes | [ ] | — | — |
| Annulation par le gestionnaire | [ ] | — | — |

**Explication :** cette partie n'est pas encore implémentée. Le modèle actuel utilise les mouvements d'entrée et de sortie de stock, pas encore les commandes clients.

**Test des droits :** à réaliser lorsque les commandes seront ajoutées.

---

## Étape 3 : Tri, recherche et filtres

- [x] Recherche et pagination sur la gestion des catégories
- [x] Filtres, tri et pagination sur l'historique des mouvements
- [ ] Recherche avec délai de déclenchement sur toutes les listes
- [ ] Paramètres disponibles dans l'adresse pour toutes les pages
- [x] Message lorsqu'aucun résultat ne correspond

**Chemin d'un filtre :** la requête HTTP est lue par le contrôleur, les valeurs sont validées puis transmises à une requête SQL préparée. La réponse est ensuite envoyée à la vue avec les résultats et la pagination.

**Test avec un grand nombre de lignes :** non réalisé à ce stade.

---

## Étape 4 : Formulaires complets

- [x] Validation côté serveur sur les formulaires principaux
- [x] Protection CSRF sur la connexion, le profil et les actions administratives
- [x] Saisie conservée après une erreur sur les formulaires concernés
- [ ] Protection complète contre le double envoi sur tous les formulaires

| Formulaire | Règles de validation | Message d'erreur |
|---|---|---|
| Connexion | e-mail, mot de passe et jeton CSRF | Identifiants incorrects ou formulaire expiré |
| Profil | nom obligatoire, ancien mot de passe, nouveau mot de passe confirmé | Message affiché dans le formulaire |
| Catégorie | nom obligatoire et longueur maximale | Message affiché dans le formulaire |
| Produit | référence, nom, prix et quantités valides | À compléter après vérification du formulaire Houssena |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` sur les entités concernées
- [ ] Suppression normale par `deleted_at`
- [ ] Listes ignorant les éléments supprimés
- [ ] Suppression définitive réservée à l'administrateur
- [ ] Règle pour les données liées documentée

**Règle choisie :** à définir avec le binôme. Pour le moment, le projet utilise surtout le champ `actif` et les contrôles de rôle.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par |
|---|---|---|---|
| Valeur du stock et alertes | [x] | 08/12/2026 | Steeven |
| Mouvements du jour et du mois | [x] | 08/12/2026 | Steeven |
| Choix de la période jour/semaine/mois | [x] | 08/12/2026 | Steeven |
| Graphique d'évolution des entrées et sorties | [x] | 08/12/2026 | Steeven |
| Totaux identiques à ceux des listes | [ ] | — | À vérifier |
| Commandes du jour et chiffre d'affaires | [ ] | — | — |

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
- [ ] Fil d'Ariane vérifié sur tous les formulaires Houssena
- [ ] Test complet retour navigateur et rafraîchissement

**Écrans testés :** connexion, tableau de bord, catégories, profil et mouvements. Les écrans fournisseurs, produits, entrées et sorties doivent encore être testés manuellement après synchronisation.

---

## Étape 9 : Design finalisé

- [x] Interface responsive basée sur Bootstrap/AdminLTE
- [x] Composants de navigation, boutons, formulaires et tableaux cohérents
- [ ] Contraste vérifié avec un outil dédié
- [ ] Affichage mobile testé sur un appareil réel
- [ ] Parcours testé par une personne extérieure au binôme

**Remarques :** l'interface commune et la page de connexion sont en place. Le test d'accessibilité et le test utilisateur restent à faire.

---

## Étape 10 : Jalon final et démonstration

- [x] Dépôt Git avec historique lisible
- [x] README avec installation, lancement et comptes de démonstration
- [x] `schema.sql` et `seed.sql` présents
- [ ] Maquettes et charte ajoutées au dépôt
- [ ] Note de recherche complète avec sources

**Scénario de démonstration :** la connexion par rôle, le tableau de bord, le profil, les catégories et les mouvements sont testables. Les scénarios d'inscription, de commandes et de clients restent à implémenter.

**Dernier commit :** `baa5419 fix: synchroniser les branches et corriger la connexion SQLite`

---

## Usage de l'IA

| Étape | Outil utilisé | Demande résumée | Vérification effectuée | Modifications apportées |
|---|---|---|---|---|
| Synchronisation | chatgpt | Résoudre les conflits Git et corriger SQLite | Syntaxe PHP, test HTTP `/login` en 200 | Routes, services, authentification et middleware fusionnés |
| Authentification | gemini | Corriger la connexion et les sessions | Comptes de démonstration et protection CSRF vérifiés | Contrôleur, vue de connexion et middleware |


**Exemple d'erreur repérée :** une première fusion conservait des marqueurs de conflit dans plusieurs fichiers. La recherche avec `rg` et la vérification `php -l` ont permis de les repérer et de les corriger.

**Notion comprise :** une route FlightPHP associe une URL et une méthode HTTP à un contrôleur ; le middleware vérifie ensuite si la session et le rôle autorisent l'action avant l'accès aux données.

---

## Journal de séance

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 08/12/2026 | À compléter | Fusion Steeven/Houssena, correction SQLite, routes, test HTTP et mise à jour du suivi | Tester toutes les pages Houssena, compléter inscription et commandes | ETU et durée à renseigner |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Steeven | Authentification, rôles, middleware, catégories, dashboard, mouvements, profil, interface et SQLite |
| Houssena | Fournisseurs, produits, entrées, sorties et état du stock |

---

## Bilan du binôme

**Points réussis :** base SQLite, authentification, rôles de base, tableau de bord, catégories, mouvements et fusion des fonctionnalités des deux branches.

**Difficultés principales :** résolution des conflits Git, harmonisation des sessions et des routes, vérification de la compatibilité entre les fonctionnalités de stock.

**Notions apprises :** les routes transmettent les requêtes aux contrôleurs, les contrôleurs valident les données et les modèles exécutent les requêtes préparées sur SQLite. Les middlewares protègent les routes avant leur exécution.

**Points à reprendre avec l'enseignant :** inscription, commandes et clients, suppression logique, droits précis par rôle sur chaque fonctionnalité et stratégie de test finale.
