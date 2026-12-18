#!/bin/bash
set -euo pipefail

BASE="${BASE:-http://localhost:8000/api/v1}"

requete() {
	local attendu="$1"
	shift
	local resultat code
	resultat=$(curl -sS -w $'\n%{http_code}' "$@")
	code="${resultat##*$'\n'}"
	CORPS="${resultat%$'\n'*}"
	if [[ "$code" != "$attendu" ]]; then
		printf 'Échec : HTTP %s attendu, reçu %s. Réponse : %s\n' "$attendu" "$code" "$CORPS" >&2
		return 1
	fi
}

requete 200 "$BASE/emprunts"
jq -e 'type == "array"' <<< "$CORPS" >/dev/null

requete 200 "$BASE/emprunts/1"
jq -e '.id == 1' <<< "$CORPS" >/dev/null

requete 404 "$BASE/emprunts/999999"
jq -e '.erreur == "Prêt introuvable"' <<< "$CORPS" >/dev/null

DATE_RETOUR=$(date -d '+14 days' +%F)
requete 201 "$BASE/emprunts" \
	-X POST -H 'Content-Type: application/json' \
	-d "{\"carte\":\"C0012\",\"livre\":\"4\",\"date_retour_prevue\":\"$DATE_RETOUR\"}"
ID=$(jq -er '.id | numbers' <<< "$CORPS")
[[ "$ID" -gt 0 ]]

requete 400 "$BASE/emprunts" \
	-X POST -H 'Content-Type: application/json' -d '{}'
jq -e '.erreur | type == "string"' <<< "$CORPS" >/dev/null

requete 204 "$BASE/emprunts/$ID" -X DELETE
[[ -z "$CORPS" ]]

requete 404 "$BASE/emprunts/$ID"
jq -e '.erreur == "Prêt introuvable"' <<< "$CORPS" >/dev/null

echo "OK"