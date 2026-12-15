# API StockManager

## Authentification

L'API utilise la session web (cookie). Connectez-vous d'abord :

```bash
BASE=http://localhost:8000
JAR=/tmp/cookies.txt
TOKEN=$(curl -s -c "$JAR" "$BASE/login" | grep -o 'name="csrf_token" value="[^"]*"' | head -n1 | sed 's/.*value="//;s/"$//')
curl -s -b "$JAR" -c "$JAR" -o /dev/null --data-urlencode "email=manager@stockmanager.local" --data-urlencode "password=ChangeMe123!" --data-urlencode "csrf_token=$TOKEN" "$BASE/login"
```

Rôles : GET = tout employé connecté ; POST/PUT = gestionnaire ou admin ; DELETE = admin.

## v1 — `/api/v1/produits`

| Verbe | Route | Succès | Échecs | Rôle |
|---|---|---|---|---|
| GET | `/api/v1/produits` | 200 | — | employé |
| GET | `/api/v1/produits/{id}` | 200 | 404 | employé |
| POST | `/api/v1/produits` | 201 + Location | 400 | gestionnaire/admin |
| PUT | `/api/v1/produits/{id}` | 200 | 400, 404 | gestionnaire/admin |
| DELETE | `/api/v1/produits/{id}` | 204 | 404, 409 (mouvements) | admin |

## v2 — `/api/v2/produits`

Mêmes routes, format de sortie différent (enveloppe `data`/`meta`, `date_creation`, `prix_vente` objet). Pagination `?page`/`?limite` (défaut 10, max 100), filtre `?categorie`.

## Différences v1/v2

| # | v1 | v2 |
|---|---|---|
| 1 | tableau racine | `{ "data": [...], "meta": {...} }` |
| 2 | `created_at` | `date_creation` |
| 3 | `prix_vente: 1500` | `prix_vente: { "valeur": 1500, "devise": "MGA" }` |
| 4 | aucune pagination | `?page`/`?limite` + meta |
| 5 | aucun filtre | `?categorie` |
| 6 | `{ "erreur": "..." }` | `{ "erreur": { "code", "message", "champs" } }` |

## Calendrier

v1 dépréciée, Sunset : Wed, 30 Jun 2027 23:59:59 GMT. Successeur : `/api/v2/produits`.

## Migration v1 → v2

1. Lire `data` au lieu de la racine.
2. Utiliser `date_creation` au lieu de `created_at`.
3. Lire `prix_vente.valeur`.
4. Gérer `meta` pour la pagination.
5. Adapter le parsing des erreurs (`erreur.message`).
