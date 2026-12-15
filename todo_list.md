# Todo-List — Projet StockManager (Binôme)

Ce document détaille la répartition des tâches entre **Steeven** et **Houssena** pour le projet **StockManager** (FlightPHP), en intégrant systématiquement les règles et pièges à éviter des **10 besoins fondamentaux d'une application**.

## Alignement avec le cahier des charges

* \[ \] **Valider le contexte choisi avec l'enseignant** : StockManager adapte le contexte général en gestion de stock. La correspondance retenue est `produit`/`categorie`/`fournisseur`/`mouvement_stock`; les entités `Customer`, `Order` et `OrderLine` du cahier des charges ne sont pas encore présentes et doivent être justifiées comme hors périmètre ou ajoutées.

* \[ \] **Respecter les livrables du cahier des charges** : README d'installation, script de schéma, jeu de données de démonstration, maquettes, application fonctionnelle et note de recherche avec une source fiable par piste.

* \[ \] **Documenter les choix et les points ouverts** : justifier FlightPHP, SQLite, PDO, AdminLTE, les sessions, les middlewares et les suppressions ; lister les décisions restantes et les fonctionnalités hors périmètre.

* \[ \] **Faire participer les deux membres à la recherche et à la démonstration** et vérifier que chacun sait présenter l'ensemble de l'application.

## Phase 0 — Initialisation (Ensemble)

* \[ \] **Architecture & Git** :

  * Installer FlightPHP via Composer.

  * Initialiser le dépôt Git avec la branche `main` stable et fixer la convention des branches (`feature/xxx`, 1 PR relue avant merge) ; préparer une démonstration reproductible.

  * Créer `config.example.php` et ajouter `config.php` (identifiants BDD, secrets) au `.gitignore`.

* \[ \] **Base de données** :

  * Valider et exécuter `schema.sql` (`utilisateur`, `categorie`, `fournisseur`, `produit`, `typemouvement`, `mouvement_stock` + vue `v_stock_actuel`).

  * Vérifier l'unicité des noms de tables et de colonnes entre Steeven et Houssena.

* \[ \] **Socle UI & Retour utilisateur (Besoins 3 & 10)** :

  * Créer le layout commun avec zone de **messages flash** (succès / erreur explicites, sans jamais exposer les erreurs techniques SQL/PDO brutes).

  * Configurer une route catch-all pour afficher une **page 404** propre en cas d'URL inexistante.

  * Prévoir pour chaque écran les états chargement, succès, erreur, liste vide et accès interdit.

## Phase 1 — Socle sécurité & Référentiels (En parallèle)

### Steeven : Accès, Droits & Catégories

* \[ \] **Authentification (Besoin 1)** :

  * Créer les routes `/login` et `/logout` avec `password_hash()` et `password_verify()` (aucun mot de passe en clair).

  * Gérer la session serveur avec régénération d'ID à la connexion.

  * *Pièges à éviter* : Afficher un message d'erreur générique (« Identifiants incorrects ») au lieu de préciser si c'est l'e-mail ou le mot de passe qui est faux, et limiter les tentatives de connexion.

  * Ajouter l'inscription et la réinitialisation du mot de passe si elles sont retenues dans le niveau de réalisation ; sinon les déclarer explicitement hors périmètre dans le README.

* \[ \] **Autorisation & Middleware (Besoin 2)** :

  * Implémenter le middleware FlightPHP vérifiant la session avant chaque route protégée.

  * Définir et contrôler côté serveur les quatre rôles du cahier des charges (`visiteur`, `utilisateur`, `gestionnaire`, `admin`) ou documenter clairement la réduction à deux rôles (`utilisateur`, `admin`) retenue pour StockManager.

  * Restreindre les actions sensibles (ex. suppression, gestion des utilisateurs) au rôle `admin` côté serveur (ne jamais se fier uniquement au masquage des boutons dans l'interface).

* \[ \] **Navigation dynamique (Besoin 3)** :

  * Mettre en place le menu principal (adapté dynamiquement selon le rôle `admin` vs `utilisateur`), le fil d'Ariane et l'indicateur de page active.

* \[ \] **CRUD Catégories (Besoins 4, 6, 7 & 10)** :

  * **Liste (`/categories`)** : Tableau avec recherche, état « liste vide » explicite et pagination si nécessaire.

  * **Formulaire (`/categories/@id`)** : Validation serveur + conservation des données saisies en cas d'erreur + protection anti-double soumission.

  * **Suppression** : Demander une confirmation explicite et bloquer la suppression d'une catégorie rattachée à des produits actifs (éviter les données orphelines / erreurs de clé étrangère).

### Houssena : Fournisseurs & Produits

* [x] **CRUD Fournisseurs (Besoins 4, 5, 6, 7 & 10)** :

  * **Liste (`/fournisseurs`)** : Tableau triable avec recherche (nom, contact, téléphone) et message clair si la liste est vide.

  * **Détail** : Fiche fournisseur affichant ses coordonnées et l'historique des entrées de stock associées (en évitant les requêtes $N+1$).

  * **Formulaire (`/fournisseurs/@id`)** : Champs typés (`tel`, validation serveur) + conservation des valeurs en cas d'erreur.

  * **Suppression** : Confirmation + contrôle des mouvements liés (suppression logique ou blocage si utilisé).

* [x] **CRUD Produits (Besoins 4, 5, 6, 7 & 10)** :

  * **Liste (`/produits`)** : Tableau paginé avec tri par colonne, barre de recherche (référence/nom), filtre par catégorie et conservation des filtres au retour.

  * **Détail (`/produits/@id`)** : Informations du produit, catégorie, stock actuel calculé, seuil d'alerte, historique des mouvements et gestion propre d'un ID inexistant (redirection 404).

  * **Formulaire** : Validation stricte côté serveur (`prix_achat >= 0`, `prix_vente >= 0`, `seuil_alerte >= 0`, unicité de `reference`).

  * **Suppression** : Confirmation modale, vérification du rôle `admin` côté serveur et blocage/archivage si le produit possède déjà des mouvements de stock.

## Phase 2 — Cœur métier : Mouvements & Pilotage (En parallèle)

### Steeven : Dashboard, Historique & Profil

* \[ \] **Tableau de bord `/` (Besoin 8)** :

  * Afficher 3 à 4 indicateurs clés datés (valeur totale du stock, nombre de produits en alerte, mouvements du jour/mois) strictement cohérents avec les totaux des listes.

  * Intégrer des graphiques pertinents (Chart.js : évolution entrées/sorties ou répartition par catégorie) et des raccourcis directs (« + Nouvelle entrée », « + Nouvelle sortie »).

* \[ \] **Alertes de seuil (Besoins 8 & 10)** :

  * Lister les produits sous leur `seuil_alerte` en combinant badge texte + icône + couleur (ne jamais utiliser la couleur seule pour signaler une alerte).

* \[ \] **Historique des mouvements `/mouvements` (Besoins 4 & 5)** :

  * Tableau paginé et triable avec filtres combinables (type entrée/sortie, produit, fournisseur, plage de dates, utilisateur) et conservation des paramètres dans l'URL.

* \[ \] **Profil & Paramètres (Besoin 9)** :

  * Page `/profil` permettant de modifier son nom et son mot de passe (en exigeant obligatoirement la saisie de l'ancien mot de passe) sans jamais permettre à l'utilisateur de modifier son propre rôle.

### Houssena : Flux de stock & État en temps réel

* [x] **Entrées de stock `/entrees` (Besoins 6 & 10)** :

  * Formulaire d'enregistrement (`id_produit`, `quantite > 0`, `prix_unitaire`, `id_fournisseur`, `motif`, `date_mouvement` par défaut à maintenant, `id_utilisateur` depuis la session).

  * Liste des dernières entrées avec confirmation visuelle claire après chaque ajout.

* [x] **Sorties de stock `/sorties` (Besoins 6 & 10)** :

  * Formulaire d'enregistrement (`id_produit`, `quantite > 0`, `motif` : vente/perte/casse).

  * **Règle critique** : Vérifier le stock disponible en base côté serveur (via `v_stock_actuel` dans une transaction) avant d'insérer la sortie pour interdire tout stock négatif, et renvoyer un message explicite (« Stock insuffisant : X disponibles ») en conservant la saisie.

* [x] **État du stock `/stock` (Besoins 4 & 8)** :

  * Exploiter la vue SQL `v_stock_actuel` pour afficher le stock calculé en temps réel, filtrable par statut (« Tous », « En alerte », « Rupture ») et triable.

## Phase 3 — Intégration, Qualité & Bonus (Ensemble)

* \[ \] **Intégration & Revue de code** :

  * Merger les branches `feature/*` sur `main` via Pull Requests relues par l'autre membre du binôme.

  * Vérifier l'utilisation systématique des requêtes préparées PDO et de `htmlspecialchars()` dans toutes les vues.

  * Vérifier que chaque choix technique est justifié et que chaque piste de recherche comporte une réponse de 3 à 5 lignes avec une source fiable.

  * Ajouter ou valider les maquettes des écrans principaux, les personas, les parcours utilisateurs, la hiérarchie visuelle, les contrastes et les états des composants.

* \[ \] **Tests croisés des pièges critiques** :

  * Tester l'accès direct aux URLs sans session ou avec un compte `utilisateur` sur une route `admin`.

  * Tester les saisies invalides (quantité négative ou nulle, sortie supérieure au stock, ID inexistant dans l'URL, double clic sur « Enregistrer »).

* \[ \] **Jeu de données & Documentation** :

  * Finaliser `seed.sql` (comptes `admin` et `utilisateur`, catégories, fournisseurs, produits avec certains sous le seuil d'alerte).

  * Rédiger le `README.md` (prérequis, installation, configuration BDD, identifiants de test).

  * Préparer un scénario de démonstration complet : se connecter ou s'inscrire, créer une donnée, créer un mouvement ou une commande selon le périmètre, filtrer une liste, tenter une action interdite, supprimer avec confirmation et consulter le dashboard.

  * Noter toute valeur chiffrée utilisée dans l'interface ou les règles métier avec sa justification ou sa source.

* \[ \] **Bonus (si temps disponible)** :

  * Export CSV/PDF de l'état du stock et de l'historique des mouvements.

  * Interface de gestion des utilisateurs réservée à l'administrateur.

  * Réinitialisation du mot de passe par e-mail, corbeille et journal `AuditLog` si le projet est réalisé au niveau avancé.

## Compléments à ajouter avant le développement

### Sécurité transversale

* \[ \] Ajouter une protection CSRF à tous les formulaires qui créent, modifient ou suppriment des données, avec vérification côté serveur.
* \[ \] Sécuriser les cookies de session (`HttpOnly`, `Secure` en HTTPS, `SameSite`) et détruire complètement la session lors de la déconnexion.
* \[ \] Limiter techniquement les tentatives de connexion avec un délai progressif ou un blocage temporaire.
* \[ \] Vérifier la propriété des données et les droits dans chaque route, y compris lors d'un accès direct par identifiant.
* \[ \] Journaliser les actions sensibles : connexion, suppression, modification des droits et changements importants.

### Formulaires et retour utilisateur

* \[ \] Distinguer clairement les routes de création et de modification et proposer un bouton « Annuler ».
* \[ \] Contrôler les formats décimaux, les dates incohérentes et les longueurs maximales des champs.
* \[ \] Afficher un message d'erreur précis par champ et un indicateur de chargement pour les traitements longs.
* \[ \] Ajouter une protection anti-double soumission côté serveur, en plus de la désactivation visuelle du bouton.

### Stock et concurrence

* \[ \] Garantir que la sortie de stock est atomique en cas d'actions simultanées : verrouiller les données nécessaires, vérifier puis insérer dans la même transaction.
* \[ \] Tester deux sorties simultanées sur le même produit afin de garantir qu'aucun stock négatif ne peut apparaître.

### Tableau de bord

* \[ \] Permettre de choisir une période (jour, semaine, mois), afficher la date de mise à jour et prévoir un état explicite lorsqu'un graphique ne contient aucune donnée.

### Suppression et périmètre

* \[ \] Prévoir, si possible, une suppression logique avec restauration au lieu d'un effacement irréversible.
* \[ \] Documenter dans le README les fonctions hors périmètre, notamment inscription, mot de passe oublié et vérification d'e-mail si elles ne sont pas exigées.

### Tests supplémentaires

* \[ \] Tester un token CSRF absent ou invalide, l'expiration de session et les cookies de session.
* \[ \] Tester les actions admin appelées directement, les contrôles de propriété et la traçabilité des suppressions.
