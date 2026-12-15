# Todo-List — TP Webservices REST avec versions (Binôme)

> **Binôme** : Steeven & Houssena — **Durée estimée** : 3 h — **Branche** : `etape-1-webservice`
> **Sources** : `TP-Webservice-Versions.md` (sujet) et `Suivi-TP-Webservice.md` (à remplir au fil du TP).
> **Règle d'or du TP** : le modèle n'est écrit qu'une seule fois ; web (HTML) et API (JSON) appellent les mêmes classes de modèle, seule la couche de sortie change.
> Chaque partie se termine par : un **commit**, la mise à jour du **tableau d'avancement** (§1 du Suivi : statut, temps, hash court) et la copie des **preuves curl** (§2 du Suivi).

## Décisions d'adaptation à StockManager (à valider ensemble avant de commencer)

Le sujet illustre le TP avec une ressource `commandes`. Pour StockManager, la ressource retenue est **`produits`**, car :

- c'est la ressource principale du dépôt, déjà gérée en web (`/produits`, `/produits/ajouter`, `/produits/<id>/modifier` dans `app/config/routes.php:113-120`) ;
- les `commandes` ont une logique métier propre (réservation de stock, transitions de statut dans `app/models/Order.php:221-228`) qui ne se prête pas à un CRUD API générique `POST/PUT/DELETE` sans la casser ;
- les produits n'ont **pas encore de modèle** : tout le SQL est dans `app/controllers/ProduitController.php` (liste :49, détail :134, formulaire/validation :239-303, suppression :336-352). La partie 1 du TP (isoler le modèle) a donc un vrai travail à faire ici.

Table de correspondance v1 → v2 pour les produits (adaptation du cahier imposé de la partie 7) :

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la liste | `[ {...}, {...} ]` | `{ "data": [...], "meta": { "page", "limite", "total" } }` |
| 2 | Nom du champ date | `created_at` | `date_creation` |
| 3 | Forme du prix de vente | `prix_vente: 1500` | `prix_vente: { "valeur": 1500, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?categorie=<id>` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |

Structure cible (adaptée à l'organisation existante du projet, pas de dossier `app/api/` séparé) :

```text
app/
├── models/Product.php                  ← créé en partie 1 (pattern des autres modèles : PDO injecté)
├── controllers/api/v1/
│   ├── ProduitControllerV1.php
│   └── ProduitPresenterV1.php          ← champs tels que la base les fournit
├── controllers/api/v2/
│   ├── ProduitControllerV2.php
│   └── ProduitPresenterV2.php          ← enveloppe, date_creation, prix_vente objet
├── middlewares/DeprecationMiddleware.php
├── Utils/Reponse.php                   ← aides ok()/erreur() JSON
└── config/routes.php                   ← groupes /api/v1 et /api/v2 ajoutés ici
docs/API.md
tests/v1.sh et tests/v2.sh
```

Points d'attention avant de coder :

- [ ] **Git d'abord (partie 0)** : l'arbre de travail contient encore les modifications non commitées du niveau 3 partie 2 et les deux fichiers du TP sont non suivis. Décider ensemble du sort de ces modifications (commit sur la branche actuelle ou stash) **avant** de créer la branche et le tag `v0`, sinon le tag ne reflétera pas l'état réel de l'application.
- [ ] **Authentification de l'API** : les routes web sont protégées par `AuthMiddleware` (redirection HTML vers `/login`). Décision retenue : API sous session, mêmes rôles que le web — `GET` : tout employé connecté, `POST`/`PUT` : `gestionnaire` ou `admin` (`ManagerMiddleware`), `DELETE` : `admin` uniquement (comme la suppression web). Les tests `curl` devront donc passer par un cookie de session (voir partie 2) — c'est aussi ce qui rend l'accès direct sans session testable.
- [ ] **DELETE = suppression logique** : côté web, supprimer un produit pose `deleted_at` et `actif = 0`, et est bloqué s'il possède des mouvements (`ProduitController.php:336-352`). L'API réutilise exactement cette règle : `DELETE` réussi → `204`, produit avec mouvements → `409` en JSON (extension assumée du tableau des codes du sujet, à noter dans le Suivi).
- [ ] Supprimer l'exemple du squelette FlightPHP (`/api/users`, `ApiExampleController`, routes `app/config/routes.php:97-101`) remplacé par la vraie API.
<<<<<<< HEAD
- [ ] **Périmètre du TP = produits uniquement.** Le sujet demande une seule ressource principale (« Remplacez-la par la ressource principale de votre application ») : c'est sur elle que sont contrôlés le modèle partagé, les codes HTTP et les deux versions. Les autres entités ne sont **pas** exposées en API dans ce TP :
  - déjà modélisées, rien à changer : utilisateurs (`User`), catégories (`Category`), commandes (`Order`), historique des mouvements (`Movement`), dashboard (`Dashboard`), journal/corbeille/reset/vérification (modèles du niveau 3) ;
  - encore en SQL dans les contrôleurs, **hors TP** (à noter comme dette technique dans le Suivi §6/§9) : fournisseurs (`FournisseurController`), écriture des entrées/sorties (`EntreeController:143`, `SortieController:104`), état du stock (`StockController`, même si le statut partagé existe déjà dans `StockStatus`). L'extension facultative (partie 10) prévoit de créer ces modèles sans les exposer en API.
=======
>>>>>>> 24f283d9d8a06d8d9e82ba35767956119fbdfb55

---

## Partie 0 — Préparation (Ensemble)

- [ ] Régler les modifications non commitées (voir décision ci-dessus), puis `git checkout -b etape-1-webservice` et `git tag v0`.
- [ ] Vérifier que l'application démarre (`composer start`) et que la page `/produits` s'affiche.
- [ ] Vérifier que `curl` fonctionne : `curl -i http://localhost:8000/produits` (on attend la redirection de connexion, c'est normal).
- [ ] Remplir l'en-tête du Suivi (binôme, classe, dépôt Git).

**Vérification** : la page HTML s'affiche, le tag `v0` existe. → Statut « Fait » dans le Suivi §1.

## Partie 1 — Isoler le modèle `Product` (Houssena, relecture Steeven)

Aujourd'hui il n'existe pas de modèle produit : créer `app/models/Product.php` en suivant le pattern des modèles existants (`Category`, `Order` : classe `final`, `PDO` injecté au constructeur — pas les méthodes statiques de l'exemple du sujet).

- [ ] `paginate()` / `count()` : reprendre les requêtes de `ProduitController::index()` (:49-99) — recherche `q`, filtre `categorie`, tri par colonne autorisée, jointure `v_stock_actuel`, `statut` calculé (`Disponible` / `En alerte` / `Rupture`), `WHERE actif = 1 AND deleted_at IS NULL`.
- [ ] `findById(int $id): ?array` : la requête du détail (`ProduitController.php:134-146`), `null` si absent.
- [ ] `create(array $data): int`, `update(int $id, array $data): bool` : les `INSERT`/`UPDATE` du formulaire (:292-302), requêtes préparées uniquement.
- [ ] `delete(int $id): bool` : suppression logique (:345), avec le contrôle « aucun mouvement » (:336-344) — retourne `false` si le produit possède des mouvements.
- [ ] `valider(array $data, ?int $idExclusion = null): array` : extraire les règles du formulaire (:253-288) — référence obligatoire et **unique** (en excluant l'id en modification), nom obligatoire, prix au format décimal ≥ 0, seuil entier ≥ 0, catégorie existante, longueurs maximales. Retourne les erreurs **par champ**.
- [ ] Rebrancher `ProduitController` sur le modèle (`index`, `detail`, `form`, `delete`) : le contrôleur ne garde que session, CSRF, flash, redirections et rendu ; plus aucun SQL dedans. La validation du formulaire web appelle `Product::valider()` (les erreurs restent affichées comme avant).
- [ ] Vérifier que les pages web s'affichent comme avant (liste, détail, création, modification, suppression refusée sur un produit avec mouvements).

**Commit** : `refactor: extraction du modèle Product`

## Partie 2 — Première route API v1 : lecture (Steeven, tests Houssena)

- [ ] Ajouter dans `app/config/routes.php` un groupe `/api/v1` (même style que le groupe protégé existant : `AuthMiddleware` + `VerifiedEmailMiddleware` + `SecurityHeadersMiddleware`) avec `GET /produits` et `GET /produits/@id`.
- [ ] Créer `app/Utils/Reponse.php` (`ok($data, $code = 200)` et `erreur(string $message, int $code)`) pour ne pas répéter `Flight::json()` partout.
- [ ] Créer `ProduitControllerV1::lister()` (appelle `Product::paginate()` sans pagination imposée : liste complète) et `::lire($id)` (200 ou 404 — le 404 JSON sera finalisé en partie 3).
- [ ] Créer `ProduitPresenterV1` qui renvoie la ligne telle quelle, et l'appliquer (`array_map`) dès maintenant pour que la v2 n'ait qu'à ajouter son propre présentateur.
- [ ] Mettre en place l'authentification pour les tests `curl` : le formulaire de connexion exige un token CSRF (`app/views/auth/login.php:26`), donc `tests/v1.sh` commencera par récupérer la page `/login` avec un jar de cookies, extraire `csrf_token`, puis poster les identifiants (comptes démo du README) avant les appels API avec `-b cookies.txt`.

**Vérification** :

```bash
bash tests/v1.sh   # ou manuellement :
curl -i -b cookies.txt http://localhost:8000/api/v1/produits
```

Contrôler : statut `200`, `Content-Type: application/json`, corps JSON valide.

**Questions du Suivi §4 à noter** : que renvoie l'API quand la table est vide ? (Réponse attendue : `200` avec `[]`, du JSON valide.) Quelles données sont identiques entre page HTML et JSON ?

**Commit** : `feat(api): GET /api/v1/produits`

## Partie 3 — Codes HTTP et erreurs JSON (Steeven)

- [ ] Compléter `lire()` : identifiant inexistant → `404` avec un corps JSON via `Reponse::erreur()`.
- [ ] Adapter le gestionnaire 404 (`app/config/routes.php:131-134`, aujourd'hui HTML uniquement) : si l'URL commence par `/api`, répondre en JSON `404 { "erreur": "Route introuvable" }`, sinon garder la page HTML existante. Couvre aussi `/api/v9/produits` (partie 8).
- [ ] Si le temps le permet : sans session sur une route `/api`, renvoyer `401` en JSON au lieu de la redirection HTML vers `/login` (touche `AuthMiddleware.php:25-28`).

**Vérification** :

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/produits/99999   # 404 + JSON
curl -i -b cookies.txt http://localhost:8000/api/v1/inconnu          # 404 + JSON
```

**Commit** : `feat(api): réponses d'erreur JSON`

## Partie 4 — Écriture : POST, PUT, DELETE (Houssena, tests Steeven)

Ajouter au groupe v1, avec les rôles du web (`ManagerMiddleware` pour POST/PUT, `AdminMiddleware` pour DELETE) :

| Verbe | Route | Succès | Échecs |
|---|---|---|---|
| POST | `/api/v1/produits` | `201` + en-tête `Location: /api/v1/produits/<id>` | `400` |
| PUT | `/api/v1/produits/<id>` | `200` | `400`, `404` |
| DELETE | `/api/v1/produits/<id>` | `204` sans corps | `404`, `409` si mouvements |

- [ ] Lire le corps JSON (`json_decode($app->request()->getBody(), true)`), répondre `400` si le corps n'est pas un tableau.
- [ ] `POST` : appeler `Product::create()` après validation (partie 5), renvoyer le produit créé en `201` avec l'en-tête `Location`.
- [ ] `PUT` : vérifier d'abord l'existence (`findById`, sinon `404`), puis `Product::update()`.
- [ ] `DELETE` : appeler `Product::delete()` (suppression logique) ; produit avec mouvements → `409 { "erreur": "..." }` ; ne jamais renvoyer de corps avec un `204`.

**Vérification** :

```bash
curl -i -b cookies.txt -X POST http://localhost:8000/api/v1/produits \
  -H "Content-Type: application/json" \
  -d '{"reference":"REF-TEST-1","nom":"Produit test","id_categorie":1,"prix_achat":1000,"prix_vente":1500,"seuil_alerte":5}'
curl -i -b cookies.txt -X PUT http://localhost:8000/api/v1/produits/<id> -H "Content-Type: application/json" -d '{...}'
curl -i -b cookies.txt -X DELETE http://localhost:8000/api/v1/produits/<id>   # compte admin
```

Après chaque appel, recharger `/produits` : le changement doit apparaître (preuve du modèle partagé). Tester aussi un `DELETE` avec un compte `utilisateur` (doit être refusé) et sur un produit seedé avec mouvements (`409`).

**Commit** : `feat(api): création, modification, suppression`

## Partie 5 — Validation et format d'erreur v1 (Houssena + Steeven)

- [ ] La validation vit dans `Product::valider()` (faite en partie 1) ; l'appeler dans `POST` et `PUT` des contrôleurs v1 **et v2**, et dans le formulaire web — une règle modifiée une fois s'applique partout.
- [ ] Format d'erreur v1 imposé : un simple message, ex. `{ "erreur": "prix_vente : entier positif ou nul attendu" }` (prendre la première erreur retournée par `valider()`).
- [ ] Vérifier qu'un produit créé via l'API avec une référence déjà utilisée est refusé (`400`).

**Vérification** :

```bash
curl -i -b cookies.txt -X POST http://localhost:8000/api/v1/produits \
  -H "Content-Type: application/json" -d '{"reference":"","nom":"","prix_vente":-5,"id_categorie":9999}'
# Réponse attendue : 400 + message d'erreur JSON
```

**Commit** : `feat(api): validation partagée`

## Partie 6 — Pourquoi versionner ? (Ensemble, 20 min)

Classer les 6 changements dans le Suivi §3, avec une phrase de justification par ligne. Réponses attendues (à savoir justifier à l'oral) :

| # | Changement | Compatible ou cassant ? |
|---|---|---|
| 1 | Ajouter le champ `email` | **Compatible** — le client ignore les champs inconnus |
| 2 | Renommer `date_cmd` → `date_commande` | **Cassant** — le client lit l'ancien nom |
| 3 | `montant` devient `{valeur, devise}` | **Cassant** — le type change (nombre → objet) |
| 4 | Paramètre facultatif `?statut=` | **Compatible** — sans le paramètre, comportement inchangé |
| 5 | Liste entourée de `{ "data": [...] }` | **Cassant** — le client attend un tableau à la racine |
| 6 | `404` au lieu d'une liste vide | **Cassant** — le code de statut change |

- [ ] Noter la stratégie choisie pour le TP : version dans l'URL (`/api/v2/...`).

## Partie 7 — Créer la version 2 (Ensemble — Steeven : tests, Houssena : présentateur, puis croisés)

**Ordre impératif : le test de non-régression d'abord.**

- [ ] **Avant toute modification du modèle** : écrire `tests/v1.sh` avec au moins 6 appels `curl` sur la v1 (liste, un produit, 404, création, validation 400, suppression) et enregistrer les réponses de référence — c'est aussi le script d'authentification de la partie 2 qui servira de base. Relancer le script après chaque changement ci-dessous et comparer avec `diff` : **la v1 ne doit pas changer d'un octet** (sauf les en-têtes de la partie 8).
- [ ] **Modèle (Houssena)** : paramètres facultatifs sur `paginate()`/`count()` pour le filtre par catégorie et la pagination (`LIMIT`/`OFFSET`), compatibles avec les appels existants sans paramètres — les pages web doivent continuer à fonctionner sans modification.
- [ ] **Présentateur v2 (Houssena)** : `{ "data": [...], "meta": {...} }`, `created_at` → `date_creation`, `prix_vente` → `{ "valeur": ..., "devise": "MGA" }`.
- [ ] **Contrôleur v2 (Steeven)** : les 6 changements du cahier adapté — enveloppe + `meta`, pagination `?page`/`?limite` (défaut 10, max 100), filtre `?categorie=`, erreurs structurées `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` à partir du tableau retourné par `Product::valider()`. En entrée `POST`/`PUT` v2, accepter `prix_vente` sous forme d'objet `{valeur, devise}` et l'extraire avant validation ; la sortie réutilise le même présentateur.
- [ ] **Routes (Steeven)** : groupe `/api/v2` dans `app/config/routes.php`, mêmes middlewares de rôles que la v1.

**Vérification** :

```bash
curl -s -b cookies.txt "http://localhost:8000/api/v2/produits?page=1&limite=5&categorie=1"
curl -s -b cookies.txt  http://localhost:8000/api/v1/produits        # inchangé
bash tests/v1.sh && diff ...   # non-régression v1
```

- [ ] Remplir le §5 du Suivi (appel testé / réponse identique oui-non / correction).
- [ ] Répondre aux questions de réflexion du Suivi §4 (partie 7). Pistes : le SQL n'est pas dupliqué car le modèle renvoie les données brutes et chaque version a son présentateur ; une nouvelle règle de validation se modifie dans `Product::valider()` uniquement (1 fichier, les contrôleurs web et API l'appellent déjà) ; le filtre facultatif aurait pu être ajouté à la v1 sans la casser (paramètre optionnel = changement compatible, cf. partie 6 n°4), mais le cahier impose de le réserver à la v2 pour garder la v1 comme référence stable.

**Commit** : `feat(api): version 2`

## Partie 8 — Annoncer le retrait de la v1 (Steeven, vérification Houssena)

- [ ] Créer `app/middlewares/DeprecationMiddleware.php` (même pattern que les autres middlewares du projet) qui ajoute aux réponses : `Deprecation: true`, `Sunset: Wed, 30 Jun 2027 23:59:59 GMT`, `Link: </api/v2/produits>; rel="successor-version"`.
- [ ] L'appliquer au groupe `/api/v1` uniquement (liste des middlewares du groupe dans `app/config/routes.php`, comme `AdminMiddleware`/`ManagerMiddleware` sur les routes web).
- [ ] Vérifier que `/api/v9/produits` renvoie bien `404` en JSON (déjà couvert en partie 3).

**Vérification** :

```bash
curl -i -b cookies.txt http://localhost:8000/api/v1/produits | head -n 12
# Les 3 en-têtes doivent apparaître ; /api/v2 ne doit PAS les avoir.
bash tests/v1.sh   # relancer : seul le corps JSON doit être comparé, pas les en-têtes
```

**Commit** : `feat(api): dépréciation de la v1`

## Partie 9 — Documenter l'API (Houssena, relecture Steeven)

Rédiger `docs/API.md` (dossier à créer à la racine) avec :

- [ ] La liste des routes de chaque version : verbe, adresse, description, codes de retour (dont le `409` du DELETE et les rôles requis par route).
- [ ] Un exemple `curl` complet par route — y compris la connexion par cookie, sinon un tiers ne peut pas utiliser l'API.
- [ ] Le tableau des différences v1/v2 (cahier adapté ci-dessus).
- [ ] Le calendrier : dépréciation de la v1 et date de retrait (`Sunset`).
- [ ] Un conseil de migration d'un client v1 → v2 en 5 lignes maximum.

**Commit** : `docs(api): documentation v1 et v2`

## Partie 10 — Pour aller plus loin (facultatif)

- [ ] `GET /api` : liste les versions disponibles et leur état (`stable`, `dépréciée`).
- [ ] En-tête `X-API-Version: 2` sur les réponses v2 (et `1` sur la v1).
- [ ] Négociation par en-tête `Accept` en plus de l'URL.
- [ ] `tests/v2.sh` complet (même couverture que `v1.sh`, y compris pagination/filtre/erreurs structurées).
- [ ] Documentation OpenAPI minimale (`openapi.yaml`) + Swagger UI.
<<<<<<< HEAD
- [ ] Modèles `Supplier` (fournisseurs) et méthodes d'écriture entrée/sortie dans `Movement`, sur le même pattern que `Product` — sans nouvelle API : c'est la « chose à améliorer si vous aviez deux heures de plus » à citer dans le bilan du Suivi (§9).
=======
>>>>>>> 24f283d9d8a06d8d9e82ba35767956119fbdfb55

## Finalisation (Ensemble)

- [ ] `bash tests/v1.sh` + `diff` : v1 identique à avant la v2 (hors en-têtes de dépréciation) ; `bash tests/v2.sh` : conforme au cahier adapté.
- [ ] Contrôle croisé des critères du sujet : aucun SQL dans les routes ni les contrôleurs d'API ; codes `200/201/204/400/404` utilisés à bon escient ; en-têtes de dépréciation sur la v1 uniquement ; les pages web `/produits` fonctionnent toujours (modèle partagé).
- [ ] Compléter le Suivi : §1 (statuts, temps, hashes), §2 (preuves curl par partie), §6 (difficultés), §7 (usage de l'IA — y compris la création de cette todo-list : demande, réponse adaptée, vérification), §8 (répartition du travail réelle), §9 (bilan : 3 notions retenues + 1 amélioration possible).
- [ ] Tag final : `git tag v1.0-api` sur la branche `etape-1-webservice`.

**Livrables** : branche `etape-1-webservice` + tag `v1.0-api` · `docs/API.md` · `tests/v1.sh` et `tests/v2.sh` · `Suivi-TP-Webservice.md` rempli.
