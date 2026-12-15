#!/bin/bash
# Tests de l'API v1 — produits (lecture).
# Prérequis : serveur démarré (composer start) sur http://localhost:8000.
# Sous Windows, lancer avec Git Bash (& "C:\Program Files\Git\bin\bash.exe" tests/v1.sh) :
# le bash WSL par défaut ne joint pas localhost du serveur Windows.
# L'API est protégée par session : on se connecte d'abord avec un cookie jar,
# en récupérant le token CSRF du formulaire de connexion.
BASE="${BASE:-http://localhost:8000}"
JAR="$(mktemp)"
trap 'rm -f "$JAR"' EXIT

echo "== Connexion (compte gestionnaire de demonstration) =="
TOKEN="$(curl -s -c "$JAR" "$BASE/login" | grep -o 'name="csrf_token" value="[^"]*"' | head -n 1 | sed 's/.*value="//; s/"$//')"
if [ -z "$TOKEN" ]; then
    echo "ERREUR : csrf_token introuvable sur $BASE/login (serveur demarre ?)"
    exit 1
fi
curl -s -b "$JAR" -c "$JAR" -o /dev/null -w "login : %{http_code}\n" \
    --data-urlencode "email=manager@stockmanager.local" \
    --data-urlencode "password=ChangeMe123!" \
    --data-urlencode "csrf_token=$TOKEN" \
    "$BASE/login"

echo
echo "== GET /api/v1/produits =="
curl -s -b "$JAR" -i "$BASE/api/v1/produits" | head -n 15

ID="$(curl -s -b "$JAR" "$BASE/api/v1/produits" | grep -o '"id":[0-9]*' | head -n 1 | grep -o '[0-9]*$')"
echo
echo "== GET /api/v1/produits/$ID =="
curl -s -b "$JAR" -i "$BASE/api/v1/produits/$ID" | head -n 15

echo
echo "== GET /api/v1/produits/99999 (404 JSON) =="
curl -s -b "$JAR" -i "$BASE/api/v1/produits/99999" | head -n 12

echo
echo "== GET /api/v1/inconnu (404 JSON, route introuvable) =="
curl -s -b "$JAR" -i "$BASE/api/v1/inconnu" | head -n 12

echo
echo "== GET /api/v9/produits (404 JSON, version inexistante) =="
curl -s -b "$JAR" -i "$BASE/api/v9/produits" | head -n 12

echo
echo "== GET /api/v1/produits SANS session (401 JSON) =="
curl -s -i "$BASE/api/v1/produits" | head -n 14

echo
echo "== Partie 4 : POST / PUT / DELETE (connexion admin pour le DELETE) =="
JAR_ADMIN="$(mktemp)"
TOKEN_ADMIN="$(curl -s -c "$JAR_ADMIN" "$BASE/login" | grep -o 'name="csrf_token" value="[^"]*"' | head -n 1 | sed 's/.*value="//; s/"$//')"
curl -s -b "$JAR_ADMIN" -c "$JAR_ADMIN" -o /dev/null \
    --data-urlencode "email=admin@stockmanager.local" \
    --data-urlencode "password=ChangeMe123!" \
    --data-urlencode "csrf_token=$TOKEN_ADMIN" \
    "$BASE/login"
trap 'rm -f "$JAR" "$JAR_ADMIN"' EXIT

REF="REF-V1-$(date +%s)"
echo "-- POST /api/v1/produits (201 + Location attendus, gestionnaire) --"
NEW_ID="$(curl -s -b "$JAR" -i -X POST -H "Content-Type: application/json" \
    -d "{\"reference\":\"$REF\",\"nom\":\"Produit test v1\",\"description\":\"cree par tests/v1.sh\",\"id_categorie\":1,\"prix_achat\":1000,\"prix_vente\":1500,\"seuil_alerte\":5}" \
    "$BASE/api/v1/produits" | tee /dev/stderr | grep -i '^Location:' | grep -o '[0-9]*$' | tr -d '\r\n')"
echo "id cree : $NEW_ID"

echo "-- PUT /api/v1/produits/$NEW_ID (200 attendu) --"
curl -s -b "$JAR" -i -X PUT -H "Content-Type: application/json" \
    -d "{\"reference\":\"$REF\",\"nom\":\"Produit test v1 modifie\",\"description\":\"modifie\",\"id_categorie\":1,\"prix_achat\":1100,\"prix_vente\":1700,\"seuil_alerte\":3}" \
    "$BASE/api/v1/produits/$NEW_ID" | head -n 12

echo "-- PUT /api/v1/produits/99999 (404 attendu) --"
curl -s -b "$JAR" -i -X PUT -H "Content-Type: application/json" \
    -d '{"reference":"X-99999","nom":"Fantome","id_categorie":1,"prix_achat":1,"prix_vente":2,"seuil_alerte":0}' \
    "$BASE/api/v1/produits/99999" | head -n 12

echo "-- POST champs invalides (400 attendu) --"
curl -s -b "$JAR" -i -X POST -H "Content-Type: application/json" \
    -d '{"reference":"","nom":"","prix_vente":-5,"id_categorie":9999,"prix_achat":100,"seuil_alerte":1}' \
    "$BASE/api/v1/produits" | head -n 12

echo "-- DELETE /api/v1/produits/$NEW_ID en gestionnaire (403 attendu, admin requis) --"
curl -s -b "$JAR" -i -X DELETE "$BASE/api/v1/produits/$NEW_ID" | head -n 12

echo "-- DELETE /api/v1/produits/1 en admin (409 attendu : mouvements existants) --"
curl -s -b "$JAR_ADMIN" -i -X DELETE "$BASE/api/v1/produits/1" | head -n 12

echo "-- DELETE /api/v1/produits/$NEW_ID en admin (204 attendu, corps vide) --"
curl -s -b "$JAR_ADMIN" -i -X DELETE "$BASE/api/v1/produits/$NEW_ID" | head -n 12

echo "-- GET /api/v1/produits/$NEW_ID apres suppression (404 attendu) --"
curl -s -b "$JAR_ADMIN" -i "$BASE/api/v1/produits/$NEW_ID" | head -n 12
