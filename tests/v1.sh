#!/bin/bash
BASE=http://localhost:8000/api/v1
# Liste des prêts
curl -sS "$BASE/emprunts"

# Prêt existant et prêt inexistant
curl -sS "$BASE/emprunts/1"
curl -sS "$BASE/emprunts/999999"

# Création d'un prêt valide
REPONSE=$(curl -sS -X POST "$BASE/emprunts" \
	-H 'Content-Type: application/json' \
	-d '{"livre_id":1,"adherent_id":1}')
printf '%s\n' "$REPONSE"
ID=$(printf '%s' "$REPONSE" | jq -r '.id')

# Validation invalide (champs obligatoires manquants)
curl -sS -X POST "$BASE/emprunts" \
	-H 'Content-Type: application/json' \
	-d '{}'

# Suppression du prêt créé
if [[ -n "$ID" && "$ID" != "null" ]]; then
	curl -sS -X DELETE "$BASE/emprunts/$ID"
fi