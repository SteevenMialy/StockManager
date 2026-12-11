# Todo-List : niveau 3, partie 1 (sécurité du compte et traçabilité)

Répartition des tâches entre **Steeven** et **Houssena** pour remplir [Avancement_binome_niveau3_partie1.md](Avancement_binome_niveau3_partie1.md).

**Répartition générale :**

- **Steeven** : étapes 1 et 2 (mot de passe oublié, vérification de l'e-mail), car il a déjà fait `AuthController`, l'inscription et le profil.
- **Houssena** : étapes 3 et 4 (journal `AuditLog`, historique des statuts), car elle a déjà fait les commandes, les rôles et la pagination.
- **Ensemble** : prérequis, outil commun d'envoi d'e-mail, tests de sécurité, jalon et fiche d'avancement.

**Branches proposées :** `feature/mot-de-passe-oublie`, `feature/verification-email`, `feature/audit-log`, `feature/historique-statuts`, avec une PR relue par l'autre membre avant le merge sur `main`.

---

## Phase 0 : avant de commencer (ensemble)

- [ ] **Vérifier les prérequis du niveau 2** et cocher la section correspondante de la fiche :
  - [ ] Produits, commandes, lignes de commande et total recalculé
  - [ ] Tri, recherche et filtres côté serveur
  - [ ] Suppression logique (`deleted_at`) et définitive (commit `b09a44d`)
  - [ ] Tableau de bord, profil et messages flash
- [ ] **Résoudre le doublon des scripts SQL** : le `schema.sql` et le `seed.sql` à la racine sont en syntaxe MySQL (`ENGINE=InnoDB`, `ENUM`), alors que l'application utilise `database/schema.sql` en SQLite. Garder une seule version à jour, ou indiquer clairement dans le README laquelle fait foi.
- [ ] **Choisir l'outil commun d'envoi d'e-mail** (il sert aux étapes 1 et 2) : un service `app/services/Mailer.php` qui écrit les e-mails dans `storage/logs/mails.log` (envoi simulé), ou MailHog/Mailpit via `docker-compose.yml`. **Responsable : Steeven**, à faire en premier pour que les deux membres l'utilisent.
- [ ] **Créer un service `AuditLogger`** (une méthode `log(action, idUtilisateur, cible, details)`) avant les étapes 1 et 2, pour que Steeven puisse journaliser ses actions. **Responsable : Houssena**, à faire en premier.
- [ ] Remplir le tableau « Identité du binôme » de la fiche.

---

## Steeven

### Étape 1 : mot de passe oublié

- [ ] **Schéma** : table `reinitialisation_mdp` (`id`, `id_utilisateur`, `token_hash`, `expires_at`, `used_at`, `created_at`, `ip`) dans `database/schema.sql`, avec un script de migration `database/migrate_password_reset.php`.
- [ ] **Route `GET /mot-de-passe-oublie`** : formulaire de saisie de l'e-mail (lien depuis la page de connexion).
- [ ] **Route `POST /mot-de-passe-oublie`** :
  - [ ] Générer le jeton avec `bin2hex(random_bytes(32))`.
  - [ ] Stocker uniquement `hash('sha256', $token)` en base, jamais le jeton en clair.
  - [ ] Définir l'expiration (proposition : 30 minutes) dans `expires_at`.
  - [ ] Invalider les anciens jetons non utilisés du même compte.
  - [ ] Envoyer le lien `/reinitialiser/{token}` avec le `Mailer`.
  - [ ] **Toujours afficher le même message**, que le compte existe ou non (« Si un compte existe pour cette adresse, un lien a été envoyé. »).
- [ ] **Limiter le nombre de demandes** : par exemple 3 demandes par adresse et par heure, plus une limite par IP. Compter en base (table `reinitialisation_mdp` ou table de tentatives), **pas en session**, car la session se contourne en supprimant le cookie.
- [ ] **Route `GET /reinitialiser/@token`** : vérifier que le jeton existe, n'a pas expiré et n'a pas été utilisé, sinon afficher un message clair.
- [ ] **Route `POST /reinitialiser/@token`** :
  - [ ] Revalider le jeton côté serveur, puis valider le nouveau mot de passe (longueur minimale, confirmation).
  - [ ] Mettre à jour `password_hash()` et `used_at = now` **dans la même transaction**.
  - [ ] Régénérer la session et rediriger vers `/login` avec un message de succès.
  - [ ] Journaliser `password_reset_requested` et `password_reset_done` avec `AuditLogger`, sans le jeton.
- [ ] Protéger les formulaires par CSRF.
- [ ] **Remplir la fiche** : durée de validité et raison, jeton haché et raison, envoi réel ou simulé, explication en 3 lignes.

### Étape 2 : vérification de l'adresse e-mail

- [ ] **Schéma** :
  - [ ] Ajouter la colonne `email_verified_at TEXT NULL` à `utilisateur`.
  - [ ] Ajouter la colonne `email_en_attente TEXT NULL` pour un changement d'adresse.
  - [ ] Créer la table `verification_email` (`id_utilisateur`, `email`, `token_hash`, `expires_at`, `used_at`).
  - [ ] Dans `seed.sql`, marquer les comptes de démonstration comme vérifiés.
- [ ] **À l'inscription** (`AuthController::register`) : créer le jeton et envoyer le lien `/verifier-email/{token}`.
- [ ] **Route `GET /verifier-email/@token`** : valider le jeton, renseigner `email_verified_at` et marquer le jeton comme utilisé.
- [ ] **Route `POST /verifier-email/renvoyer`** : renvoyer le lien, avec une limite (par exemple 1 envoi par minute).
- [ ] **Middleware `VerifiedEmailMiddleware`** : définir la règle d'accès. Proposition : avant vérification, le compte peut consulter son profil et la boutique, mais ne peut pas passer de commande ni faire d'action d'écriture. Afficher un bandeau « Adresse non vérifiée » avec un bouton de renvoi.
- [ ] **Changement d'adresse depuis `/profil`** :
  - [ ] La nouvelle adresse va dans `email_en_attente` et un lien lui est envoyé.
  - [ ] L'ancienne adresse reste active tant que la nouvelle n'est pas confirmée.
  - [ ] À la confirmation : `email = email_en_attente`, puis `email_en_attente = NULL`. Vérifier que la nouvelle adresse n'est pas déjà prise.
  - [ ] Journaliser `email_changed` avec `AuditLogger`.
- [ ] **Remplir la fiche** : règle retenue pour l'accès avant vérification, avec sa justification.

---

## Houssena

### Étape 3 : journal des actions sensibles

- [ ] **Schéma** : table `audit_log` (`id`, `action`, `id_utilisateur` NULL, `cible_type`, `cible_id`, `details` en JSON, `ip`, `user_agent`, `created_at`), avec des index sur `action`, `id_utilisateur` et `created_at`.
- [ ] **Service `AuditLogger`** (voir la phase 0), avec un filtre qui **retire les clés sensibles** (`password`, `mot_de_passe`, `token`, `csrf`) de `details`.
- [ ] **Brancher la journalisation** sur les actions suivantes :
  - [ ] Connexion échouée (`login_failed`, avec l'e-mail saisi mais pas le mot de passe) dans `AuthController::login`.
  - [ ] Connexion réussie et déconnexion (facultatif mais utile).
  - [ ] Suppression logique (`soft_delete`) : produits, fournisseurs, catégories, utilisateurs.
  - [ ] Suppression définitive (`hard_delete`) et restauration depuis la corbeille (`restore`) dans `AdminController`.
  - [ ] Changement de rôle (`role_changed`, ancien et nouveau rôle) dans `AdminController::updateRole`.
  - [ ] Réinitialisation du mot de passe et changement d'e-mail (Steeven appelle le service).
- [ ] **Écran `GET /admin/journal`** avec `AdminMiddleware`, donc un refus (403) pour tout autre rôle :
  - [ ] Liste paginée, en réutilisant la pagination déjà faite.
  - [ ] Filtres par action, par utilisateur et par plage de dates, conservés dans l'URL.
  - [ ] Ajouter le lien dans le menu admin.
- [ ] **Remplir la fiche** : tableau « Action / raison de la journaliser ».

### Étape 4 : historique des changements de statut des commandes

> Une grande partie existe déjà : la table `historique_commande`, les transitions dans `Order::updateStatus` et l'affichage dans `orders/detail.php`. Il reste surtout à vérifier et documenter.

- [ ] Vérifier que **chaque** changement de statut passe par `Order::updateStatus`, y compris l'annulation par le client (`StoreController::cancelOrder`) et la création (`null` vers `nouvelle`).
- [ ] Vérifier que l'historique s'affiche dans l'ordre chronologique **aussi côté client** (`store/order-detail.php`).
- [ ] Vérifier que le formulaire de changement de statut ne propose que les transitions possibles depuis le statut actuel.
- [ ] Vérifier que le contrôle côté serveur refuse une transition interdite envoyée à la main (Postman ou curl).
- [ ] **Remplir la fiche** : tableau des transitions, d'après le code actuel :

  | Départ | Ensuite | Rôle |
  |---|---|---|
  | nouvelle | confirmee, annulee | gestionnaire/admin (annulee aussi pour le client propriétaire) |
  | confirmee | preparation, annulee | gestionnaire/admin (annulee aussi pour le client propriétaire) |
  | preparation | expediee, annulee | gestionnaire/admin |
  | expediee | livree | gestionnaire/admin |
  | livree / annulee | aucun (statut final) | personne |

---

## Ensemble

### Étape 5 : tests de sécurité

Chaque membre teste la partie de l'autre (tests croisés) et note le « résultat constaté » dans la fiche.

| Test | Testé par |
|---|---|
| Jeton de réinitialisation expiré (modifier `expires_at` en base) | Houssena |
| Jeton déjà utilisé (réutiliser le même lien) | Houssena |
| Adresse inconnue : message identique | Houssena |
| Plusieurs demandes rapprochées : limite appliquée | Houssena |
| Accès à une fonction bloquée sans e-mail vérifié | Houssena |
| `/admin/journal` avec un compte non administrateur : refus (403) | Steeven |
| Transition de statut interdite envoyée à la main : refus | Steeven |
| Client qui tente d'annuler une commande `expediee` : refus | Steeven |
| Aucun mot de passe ni jeton visible dans `audit_log` | Steeven |

- [ ] Ajouter les « autres tests réalisés » (CSRF absent, jeton modifié d'un caractère, changement vers une adresse déjà utilisée…).

### Étape 6 : jalon

- [ ] Merger toutes les branches sur `main` et garder des messages de commit lisibles.
- [ ] Mettre à jour le `README` : installation, migrations, comptes de démonstration (vérifiés), **méthode d'envoi des e-mails** (où lire les liens simulés).
- [ ] Mettre à jour `schema.sql` et `seed.sql` (nouvelles tables et colonnes).
- [ ] Répéter la démonstration : mot de passe oublié de bout en bout, inscription puis vérification, consultation du journal filtré.
- [ ] Noter l'adresse du dernier commit dans la fiche.

### Fiche d'avancement, au fil de l'eau

- [ ] Mettre à jour les statuts et les dates de la « Vue d'ensemble » à chaque étape terminée.
- [ ] Cocher chaque fonction, avec la date et la colonne « Réalisé par ».
- [ ] Ajouter une ligne dans « Journal de séance » à chaque séance.
- [ ] Déclarer chaque usage de l'IA (cette todo-list comprise), avec un exemple de réponse fausse ou inadaptée.
- [ ] Remplir « Répartition du travail » et « Bilan » à la fin.
