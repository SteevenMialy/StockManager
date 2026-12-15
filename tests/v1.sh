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
