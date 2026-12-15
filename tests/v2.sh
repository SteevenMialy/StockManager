#!/bin/bash
# Tests de l'API v2 — produits.
# Prérequis : serveur démarré (composer start) sur http://localhost:8000.
# Sous Windows, lancer avec Git Bash (& "C:\Program Files\Git\bin\bash.exe" tests/v2.sh) :
# le bash WSL par défaut ne joint pas localhost du serveur Windows.
# L'API est protégée par session : connexion gestionnaire puis admin (jar de cookies + CSRF).
BASE="${BASE:-http://localhost:8000}"
JAR="$(mktemp)"
JAR_ADMIN="$(mktemp)"
trap 'rm -f "$JAR" "$JAR_ADMIN"' EXIT

se_connecter() {
    local email="$1" jar="$2"
    local token
    token="$(curl -s -c "$jar" "$BASE/login" | grep -o 'name="csrf_token" value="[^"]*"' | head -n 1 | sed 's/.*value="//; s/"$//')"
    if [ -z "$token" ]; then
        echo "ERREUR : csrf_token introuvable sur $BASE/login (serveur demarre ?)"
        exit 1
    fi
    curl -s -b "$jar" -c "$jar" -o /dev/null -w "login $email : %{http_code}\n" \
        --data-urlencode "email=$email" \
        --data-urlencode "password=ChangeMe123!" \
        --data-urlencode "csrf_token=$token" \
        "$BASE/login"
}

echo "== Connexions (gestionnaire pour GET/POST/PUT, admin pour DELETE) =="
se_connecter "manager@stockmanager.local" "$JAR"
se_connecter "admin@stockmanager.local" "$JAR_ADMIN"

echo
echo "== GET /api/v2/produits (enveloppe data/meta, valeurs par defaut page=1 limite=10) =="
BODY="$(curl -s -b "$JAR" "$BASE/api/v2/produits?limite=2")"
echo "$BODY" | head -c 400; echo
echo "$BODY" | grep -q '"meta":{"page":1,"limite":2' && echo "OK meta page/limite" || echo "KO meta"
echo "$BODY" | grep -q '"date_creation"' && echo "OK date_creation present" || echo "KO date_creation"
echo "$BODY" | grep -q '"created_at"' && echo "KO created_at encore present" || echo "OK created_at absent"
echo "$BODY" | grep -q '"prix_vente":{"valeur":' && echo "OK prix_vente objet {valeur, devise}" || echo "KO prix_vente objet"

echo
echo "== GET /api/v2/produits?page=2&limite=2 (pagination) =="
curl -s -b "$JAR" "$BASE/api/v2/produits?page=2&limite=2" | head -c 300; echo

echo
echo "== GET /api/v2/produits?categorie=2 (filtre) =="
curl -s -b "$JAR" "$BASE/api/v2/produits?categorie=2" | head -c 400; echo

echo
echo "== GET /api/v2/produits/1 (detail transforme) =="
curl -s -b "$JAR" -i "$BASE/api/v2/produits/1" | head -n 12

echo
echo "== GET /api/v2/produits/99999 (404 structure) =="
curl -s -b "$JAR" -i "$BASE/api/v2/produits/99999" | head -n 12

echo
echo "== GET /api/v2/produits SANS session (401 structure) =="
curl -s -i "$BASE/api/v2/produits" | head -n 14

REF="REF-V2-$(date +%s)"
echo
echo "== POST /api/v2/produits avec prix_vente objet (201 attendu) =="
RESP="$(curl -s -b "$JAR" -w '\n%{http_code}' -X POST -H "Content-Type: application/json" \
    -d "{\"reference\":\"$REF\",\"nom\":\"Produit test v2\",\"description\":\"cree par tests/v2.sh\",\"id_categorie\":1,\"prix_achat\":1000,\"prix_vente\":{\"valeur\":1500,\"devise\":\"MGA\"},\"seuil_alerte\":5}" \
    "$BASE/api/v2/produits")"
echo "$RESP"
NEW_ID="$(echo "$RESP" | grep -o '"id":[0-9]*' | head -n 1 | grep -o '[0-9]*$')"

echo
echo "== POST /api/v2/produits champs invalides (400 structure VALIDATION + champs) =="
curl -s -b "$JAR" -i -X POST -H "Content-Type: application/json" \
    -d '{"reference":"","nom":"","prix_vente":{"valeur":-5,"devise":"MGA"},"id_categorie":9999,"prix_achat":100,"seuil_alerte":1}' \
    "$BASE/api/v2/produits" | head -n 12

echo
echo "== PUT /api/v2/produits/$NEW_ID (200 attendu) =="
curl -s -b "$JAR" -i -X PUT -H "Content-Type: application/json" \
    -d "{\"reference\":\"$REF\",\"nom\":\"Produit test v2 modifie\",\"id_categorie\":1,\"prix_achat\":1100,\"prix_vente\":{\"valeur\":1700,\"devise\":\"MGA\"},\"seuil_alerte\":3}" \
    "$BASE/api/v2/produits/$NEW_ID" | head -n 12

echo
echo "== DELETE /api/v2/produits/$NEW_ID en gestionnaire (403 structure attendu) =="
curl -s -b "$JAR" -i -X DELETE "$BASE/api/v2/produits/$NEW_ID" | head -n 12

echo
echo "== DELETE /api/v2/produits/1 en admin (409 structure attendu : mouvements) =="
curl -s -b "$JAR_ADMIN" -i -X DELETE "$BASE/api/v2/produits/1" | head -n 12

echo
echo "== DELETE /api/v2/produits/$NEW_ID en admin (204 attendu) =="
curl -s -b "$JAR_ADMIN" -i -X DELETE "$BASE/api/v2/produits/$NEW_ID" | head -n 12

echo
echo "== GET /api/v2/produits/$NEW_ID apres suppression (404 structure attendu) =="
curl -s -b "$JAR_ADMIN" -i "$BASE/api/v2/produits/$NEW_ID" | head -n 12
