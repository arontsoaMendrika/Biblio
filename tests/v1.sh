#!/bin/bash
# Controle de l'API v1 : codes HTTP et forme des reponses.
#
# Deux usages :
#   ./tests/v1.sh         verifie que tout repond comme prevu (a lancer n'importe quand)
#   ./tests/v1.sh ref     en plus, enregistre les reponses dans tests/ref_v1/ comme reference
#   ./tests/v1.sh diff    compare les reponses d'aujourd'hui a cette reference
#
# Le mode diff sert avant / apres l'arrivee de la v2 : c'est la preuve demandee par la
# section 5 du suivi, « la v1 n'a pas bouge ». Les identifiants crees et les dates changent
# a chaque passage, donc on les remplace par ID et DATE avant de comparer : sinon le diff
# serait rouge tous les jours sans qu'on ait touche a une ligne de code.
#
# Il faut un serveur qui tourne :  php -S localhost:8000 -t public public/index.php
# et une base fraiche :            php database/init.php
set -euo pipefail

BASE="${BASE:-http://localhost:8000/api/v1}"
MODE="${1:-verifie}"
REF="$(cd "$(dirname "$0")" && pwd)/ref_v1"
SORTIE=""
case "$MODE" in
	ref)  SORTIE="$REF" ;;
	diff) SORTIE="$(mktemp -d "${TMPDIR:-/tmp}/v1-actuel.XXXXXX")" ;;
	verifie) ;;
	*) printf "usage : %s [ref|diff]\n" "$0" >&2; exit 2 ;;
esac
[[ -n "$SORTIE" ]] && mkdir -p "$SORTIE"

CORPS=""
ID=""

# Enregistre une reponse, en remplacant ce qui bouge d'un jour a l'autre.
garder() {
	[[ -z "$SORTIE" ]] && return 0
	local nom="$1"
	local texte="$CORPS"
	[[ -n "$ID" ]] && texte="${texte//\"id\":$ID,/\"id\":ID,}"
	printf '%s\n' "$texte" \
		| sed -E 's/[0-9]{4}-[0-9]{2}-[0-9]{2}/DATE/g' \
		> "$SORTIE/$nom.json"
}

requete() {
	local attendu="$1" nom="$2"
	shift 2
	local resultat code
	resultat=$(curl -sS -w $'\n%{http_code}' "$@")
	code="${resultat##*$'\n'}"
	CORPS="${resultat%$'\n'*}"
	if [[ "$code" != "$attendu" ]]; then
		printf 'Echec [%s] : HTTP %s attendu, recu %s. Reponse : %s\n' "$nom" "$attendu" "$code" "$CORPS" >&2
		return 1
	fi
	garder "$nom"
}

# --- 1. la liste ---------------------------------------------------------------
requete 200 liste "$BASE/emprunts"
jq -e 'type == "array"' <<< "$CORPS" >/dev/null
jq -e 'length > 0' <<< "$CORPS" >/dev/null
# la v1 est a plat : pas d'objet adherent, et la date s'appelle date_emprunt
jq -e '.[0] | has("date_emprunt") and has("numero_carte") and (has("adherent") | not)' <<< "$CORPS" >/dev/null

# --- 2. un pret ----------------------------------------------------------------
requete 200 un_pret "$BASE/emprunts/1"
jq -e '.id == 1' <<< "$CORPS" >/dev/null

# --- 3. un pret qui existe pas ---------------------------------------------------
requete 404 introuvable "$BASE/emprunts/999999"
jq -e '.erreur | type == "string"' <<< "$CORPS" >/dev/null

# --- 4. creation ----------------------------------------------------------------
DATE_RETOUR=$(date -d '+14 days' +%F)
requete 201 creation "$BASE/emprunts" \
	-X POST -H 'Content-Type: application/json' \
	-d "{\"carte\":\"C0012\",\"livre\":\"4\",\"date_retour_prevue\":\"$DATE_RETOUR\"}"
ID=$(jq -er '.id | numbers' <<< "$CORPS")
[[ "$ID" -gt 0 ]]
garder creation   # on refait avec ID connu, pour que la reference soit comparable

# --- 5. validation refusee -------------------------------------------------------
requete 400 validation "$BASE/emprunts" \
	-X POST -H 'Content-Type: application/json' -d '{}'
jq -e '.erreur | type == "string"' <<< "$CORPS" >/dev/null

# --- 6. prolongation (PUT) -------------------------------------------------------
requete 200 prolongation "$BASE/emprunts/$ID" \
	-X PUT -H 'Content-Type: application/json' \
	-d "{\"date_retour_prevue\":\"$(date -d '+21 days' +%F)\"}"
jq -e --argjson id "$ID" '.id == $id' <<< "$CORPS" >/dev/null

# prolonger au dela de la duree maximum est refuse
requete 400 prolongation_trop_loin "$BASE/emprunts/$ID" \
	-X PUT -H 'Content-Type: application/json' -d '{"date_retour_prevue":"2099-01-01"}'

# --- 7. suppression --------------------------------------------------------------
requete 204 suppression "$BASE/emprunts/$ID" -X DELETE
[[ -z "$CORPS" ]]   # un 204 ne doit rien renvoyer du tout

requete 404 apres_suppression "$BASE/emprunts/$ID"

# --- 8. en-tetes de depreciation sur la v1 -----------------------------------------
ENTETES=$(curl -sS -D - -o /dev/null "$BASE/emprunts")
grep -qi '^Deprecation: true' <<< "$ENTETES"
grep -qi '^Sunset: ' <<< "$ENTETES"
grep -qi '^Link: .*successor-version' <<< "$ENTETES"

if [[ "$MODE" == "diff" ]]; then
	if diff -r "$REF" "$SORTIE"; then
		printf 'OK : la v1 repond exactement comme la reference\n'
		rm -rf "$SORTIE"
	else
		printf 'DIFFERENCE : la v1 a change depuis la reference (voir ci dessus)\n' >&2
		exit 1
	fi
elif [[ "$MODE" == "ref" ]]; then
	printf 'OK : reference enregistree dans %s\n' "$REF"
else
	printf 'OK : 11 verifications sur la v1\n'
fi
