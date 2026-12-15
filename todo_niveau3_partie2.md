# Todo-List : niveau 3, partie 2 (confort et robustesse)

Répartition des tâches entre **Steeven (ETU004112)** et **Houssena (ETU004179)** pour remplir [Avancement_binome_niveau3_partie2.md](Avancement_binome_niveau3_partie2.md).

Suite de [todo_niveau3_partie1.md](todo_niveau3_partie1.md).

**Répartition générale :**

- **Steeven** : étapes 2 et 3 (alertes du tableau de bord, préférences de l'utilisateur). C'est la suite du tableau de bord et du profil, qu'il a déjà faits.
- **Houssena** : étapes 1 et 4 (corbeille et restauration, perte de connexion). C'est la suite de son journal `AuditLog`, des entrées, des sorties et des commandes.
- **Ensemble** : prérequis, contrôle qualité final, jalon, démonstration et bilan.

**Branches proposées :** `feature/corbeille`, `feature/alertes-dashboard`, `feature/preferences`, `feature/hors-ligne`, avec une PR relue par l'autre membre avant le merge sur `dev`, puis `dev` vers `main` au jalon.

---

## Phase 0 : prérequis, finir la partie 1 (ensemble)

- [x] Mot de passe oublié (Steeven, partie 1, étape 1)
- [x] Vérification de l'adresse e-mail (Steeven, partie 1, étape 2)
- [ ] **Journal `AuditLog` et écran `/admin/journal`** (Houssena, partie 1, étape 3). C'est **bloquant** pour l'étape 1 ci-dessous, qui doit journaliser restaurations et suppressions définitives.
- [ ] **Historique des statuts vérifié et documenté** (Houssena, partie 1, étape 4)
- [ ] **Tests de sécurité croisés de la partie 1** (étape 5), notés dans la fiche de la partie 1
- [ ] Brancher `AuditLogger` dans le mot de passe oublié et le changement d'adresse (Steeven, dès que le service existe)
- [ ] Cocher la section « Prérequis » de la fiche de la partie 2 et noter les points encore fragiles

---

## Houssena

### Étape 1 : corbeille et restauration

> Une base existe déjà : `/admin/corbeille`, la restauration et la suppression définitive dans `AdminController` (catégories, produits, fournisseurs). Il reste surtout à compléter et à documenter.

- [ ] **Écran de la corbeille** : vérifier qu'il liste bien tous les éléments où `deleted_at` est renseigné, avec le type, le nom, la date de suppression et, si possible, l'auteur. Ajouter la pagination et un filtre par type.
- [ ] **Étendre aux utilisateurs** si la suppression logique d'un compte existe (sinon, écrire dans la fiche pourquoi c'est hors périmètre).
- [ ] **Restauration** : vérifier le contrôle CSRF, le message de succès et le cas d'un élément introuvable ou déjà restauré.
- [ ] **Suppression définitive réservée à l'administrateur** : vérifier `AdminMiddleware` et le contrôle côté serveur. Garder le blocage existant quand des données liées existent (mouvements, produits) et demander une confirmation explicite.
- [ ] **Journaliser** `restore` et `hard_delete` avec `AuditLogger` (type, id et nom de l'élément).
- [ ] **Règle pour les données liées.** Proposition :
  - restaurer un produit dont la catégorie est dans la corbeille : refuser avec un message (« Restaurez d'abord la catégorie X ») ou restaurer aussi la catégorie, à trancher ;
  - restaurer une catégorie ne restaure pas automatiquement ses produits.
- [ ] Vérifier que les éléments supprimés n'apparaissent plus dans les listes, les menus déroulants (produit d'une sortie, fournisseur d'une entrée), les statistiques du tableau de bord ni la boutique.
- [ ] **Remplir la fiche** : règle des données liées avec sa justification, et réponse sur le vidage automatique. Proposition : non, pas de vidage automatique, car la suppression définitive est irréversible et doit rester une décision consciente de l'administrateur. On peut citer en alternative une purge manuelle des éléments de plus de 30 jours.

### Étape 4 : gestion de la perte de connexion

- [ ] **Détection en ligne ou hors ligne** dans `public/assets/app.js` : écouter les événements `online` et `offline` et afficher un bandeau fixe « Vous êtes hors ligne » (texte et icône), retiré au retour du réseau.
- [ ] **Envoi des formulaires sensibles avec `fetch`** (entrée, sortie, passer commande, changement de statut) :
  - [ ] si `fetch` échoue (`TypeError`, pas de réponse), afficher un message clair : « La connexion a été perdue, rien n'a été enregistré » ;
  - [ ] **conserver la saisie** : ne pas recharger la page ; en option, sauvegarder dans `sessionStorage` et restaurer au rechargement ;
  - [ ] ajouter un **bouton « Réessayer »** qui renvoie la même requête ;
  - [ ] réactiver le bouton « Enregistrer », que `app.js` désactive aujourd'hui à l'envoi.
- [ ] **Aucun doublon au nouvel essai (idempotence côté serveur)** :
  - [ ] ajouter un champ caché `idempotency_key` (UUID généré à l'affichage du formulaire, ou `crypto.randomUUID()`) ;
  - [ ] créer une table `requete_traitee` (`cle` UNIQUE, `id_utilisateur`, `route`, `resultat`, `created_at`) ;
  - [ ] si la clé a déjà été traitée, renvoyer le résultat déjà enregistré sans réinsérer ;
  - [ ] faire l'insertion de la clé et l'action **dans la même transaction**.
- [ ] **Tester** avec l'outil réseau du navigateur (onglet Réseau, mode « Hors ligne ») :
  - [ ] couper le réseau avant l'envoi ;
  - [ ] plus difficile : couper après l'envoi mais avant la réponse, par exemple avec un `sleep(5)` temporaire côté serveur, puis réessayer et vérifier qu'il n'y a **qu'une seule** sortie de stock ou commande en base.
- [ ] **Remplir la fiche** : méthode du test et résultat, et explication en 3 lignes (la requête a pu arriver au serveur alors que la réponse s'est perdue ; un nouvel essai renvoie la même action ; la clé d'idempotence unique permet au serveur de la reconnaître).

---

## Steeven

### Étape 2 : alertes du tableau de bord

> Une base existe déjà : `Dashboard::alerts()` liste les produits où `stock_actuel <= seuil_alerte`, avec des badges « Rupture » et « Sous le seuil », et `/stock` a un filtre `statut` (« En alerte », « Rupture »).

- [ ] **Alerte de stock bas** : garder le seuil **propre à chaque produit** (`produit.seuil_alerte`) et vérifier que le calcul est fait en SQL (vue `v_stock_actuel`), pas en PHP.
- [ ] **Alerte de commandes en retard.** Définir le critère, par exemple :
  - commande `nouvelle` ou `confirmee` depuis plus de 2 jours ;
  - ou `preparation` ou `expediee` depuis plus de 5 jours (date du dernier changement dans `historique_commande`).
  - [ ] Requête SQL avec `datetime('now', '-2 days')`, en excluant les statuts `livree` et `annulee`.
  - [ ] Stocker les délais dans des constantes nommées, justifiées dans la fiche.
- [ ] **Texte et icône pour chaque alerte**, pas la couleur seule : par exemple « Rupture » avec une icône, ou « 3 commandes en retard » avec une icône d'horloge.
- [ ] **Lien vers la liste filtrée** :
  - [ ] stock bas vers `/stock?statut=En+alerte`, rupture vers `/stock?statut=Rupture` ;
  - [ ] commandes en retard vers `/commandes?retard=1`, en ajoutant ce filtre côté serveur dans `OrderManagementController`, avec la même requête que l'alerte pour que les chiffres correspondent ;
  - [ ] vérifier que le nombre affiché sur le tableau de bord est **égal** au nombre de lignes de la liste filtrée.
- [ ] Afficher les alertes « commandes » seulement aux gestionnaires et administrateurs (le rôle `utilisateur` n'a pas accès à `/commandes`).
- [ ] Ajouter dans `seed.php` une commande ancienne pour pouvoir montrer l'alerte en démonstration.
- [ ] **Remplir la fiche** : définitions retenues et requête SQL du stock bas copiée dans la fiche.

### Étape 3 : préférences de l'utilisateur

- [ ] **Schéma** : table `preference_utilisateur` (`id_utilisateur` PK et FK, `langue` CHECK `fr`/`en` DEFAULT `fr`, `notifications` 0/1 DEFAULT 1, `updated_at`), ajoutée dans `database/schema.sql` et `init.php`.
- [ ] **Organisation des traductions** : fichiers `app/lang/fr.php` et `app/lang/en.php` qui renvoient un tableau `clé => texte`, plus une fonction `t('menu.produits')` (classe `app/Utils/Lang.php`), avec repli sur le français si une clé manque.
- [ ] **Traduire au moins les libellés principaux** : menu latéral, titres des pages, boutons communs (Enregistrer, Annuler, Supprimer), messages flash fréquents, page de connexion. Mettre `<html lang="…">` dynamique.
- [ ] **Écran des préférences** dans `/profil` (ou `/profil/preferences`) : choix de la langue et case « Recevoir les notifications ». Enregistrement en `POST` avec CSRF, côté serveur.
- [ ] **Charger les préférences à la connexion** (`AuthController::login`) et à chaque requête (`AuthMiddleware`), depuis la base et pas depuis un cookie, pour les retrouver depuis un autre navigateur.
- [ ] **Effet des notifications** : définir ce qu'elles activent. Proposition : les e-mails simulés de suivi de commande (changement de statut) et le bandeau d'alertes du tableau de bord. Si elles sont désactivées, pas d'e-mail de statut. Les e-mails de sécurité (réinitialisation, vérification) sont **toujours** envoyés.
- [ ] **Tester** : changer la langue, se déconnecter, se reconnecter dans un autre navigateur (ou en navigation privée) et vérifier que la langue est conservée.
- [ ] **Remplir la fiche** : organisation des traductions et justification (un fichier par langue, facile à compléter ; les clés évitent de dupliquer les vues).

---

## Ensemble

### Étape 5 : contrôle qualité final

- [ ] **Secrets** : vérifier que `app/config/config.php`, `*.sqlite`, `app/log/mails.log` et `User.txt` sont ignorés par Git, et que l'historique ne contient pas de mot de passe réel (`git log -p | grep -i password`). Les mots de passe de démonstration `ChangeMe123!` sont acceptables s'ils sont documentés comme tels.
- [ ] **Droits sur chaque route**, y compris les nouvelles. Tester avec chaque rôle (visiteur, utilisateur, gestionnaire, admin) :
  - `/admin/corbeille`, `/admin/journal` : admin seulement, refus (403) ou redirection sinon ;
  - `/profil/preferences` : chaque utilisateur ne modifie que ses propres préférences ;
  - `/commandes?retard=1` : gestionnaire et admin seulement.
- [ ] **Recréer la base de zéro** : supprimer `database/stockmanager.sqlite`, lancer `php database/init.php` puis `php database/seed.php`, et vérifier qu'il n'y a aucune erreur.
- [ ] **Résoudre les doublons des scripts SQL** (`schema.sql` et `seed.sql` à la racine en MySQL, ou `database/` en SQLite) : garder une seule source.
- [ ] **Relire sur téléphone** (mode responsive du navigateur, ou vrai téléphone sur le réseau local) et sur ordinateur : connexion, boutique, commande, tableau de bord, profil.
- [ ] **README** : liste des fonctions non terminées, avec leur état.
- [ ] (Optionnel) Tests automatisés (PHPUnit ou script curl) sur les parcours critiques : connexion, sortie de stock sans stock négatif, réinitialisation du mot de passe.
- [ ] **Remplir la fiche** : faiblesses connues, expliquées honnêtement. Exemple : la limite des tentatives de connexion est stockée en session, donc contournable en supprimant le cookie.

### Étape 6 : jalon final et démonstration

- [ ] Merger les branches sur `dev`, puis `dev` sur `main`, avec un historique de commits lisible.
- [ ] Mettre à jour le `README` : installation, `init.php` et `seed.php`, comptes de démonstration, e-mails simulés dans `app/log/mails.log`, URL dans `config.php`.
- [ ] Mettre à jour `schema.sql` et `seed.sql`.
- [ ] Compléter la note de recherche, avec ses sources.
- [ ] **Répéter le scénario de démonstration**, chacun présente au moins une partie de l'autre :
  - [ ] Mot de passe oublié : suivre le lien depuis `mails.log` (Steeven)
  - [ ] Inscription, puis vérification de l'adresse (Steeven)
  - [ ] Changement de statut d'une commande et son historique (Houssena)
  - [ ] Suppression, corbeille, puis restauration (Houssena)
  - [ ] Alerte de stock bas, puis lien vers la liste filtrée (Steeven)
  - [ ] Changement de langue, conservée après reconnexion (Steeven)
  - [ ] Journal admin où l'on retrouve les actions précédentes (Houssena)
  - [ ] Perte de connexion pendant un envoi de formulaire, puis nouvel essai sans doublon (Houssena)
- [ ] Noter l'adresse du dernier commit dans la fiche.

### Fiche d'avancement, au fil de l'eau

- [ ] Mettre à jour les statuts et les dates de la « Vue d'ensemble » à chaque étape terminée.
- [ ] Cocher chaque fonction, avec la date et le numéro ETU dans la colonne « Réalisé par ».
- [ ] Ajouter une ligne dans « Journal de séance » à chaque séance.
- [ ] Déclarer chaque usage de l'IA, avec un exemple de réponse fausse et une notion comprise grâce à l'IA.
- [ ] Remplir « Répartition du travail » et le « Bilan final du projet », y compris l'évolution de votre usage de l'IA du niveau 1 au niveau 3.
