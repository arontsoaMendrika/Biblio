#!/usr/bin/env bash
# Usage : php database/init.php && php -S localhost:8000 -t public   (autre terminal)
#         bash docs/test-adherents.sh
B=${1:-http://localhost:8000}; J=$(mktemp); O=$(mktemp); H=$(mktemp); ECHECS=0
EMAIL_TEST="neo-test-$$@univ.example"
EMAIL_TEST_MAJ=$(printf '%s' "$EMAIL_TEST" | tr '[:lower:]' '[:upper:]')
code() { curl -s -o "$O" -w "%{http_code}" -b "$J" -c "$J" "$@"; }
jeton() { curl -s -b "$J" -c "$J" "$B$1" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
verifie() { # description, attendu, obtenu
  if [ "$2" = "$3" ]; then echo "OK      $1 ($3)"; else echo "ÉCHEC   $1 : attendu $2, obtenu $3"; ECHECS=$((ECHECS+1)); fi
}

verifie "Liste"                                   200 "$(code $B/adherents)"
verifie "Identifiant inexistant"                  404 "$(code $B/adherents/9999)"
verifie "Identifiant non numérique"               404 "$(code $B/adherents/abc)"
verifie "Adresse inconnue"                        404 "$(code $B/nimporte-quoi)"
verifie "Formulaire de création"                  200 "$(code $B/adherents/nouveau)"
verifie "POST sans jeton CSRF refusé"             403 "$(code -X POST -d 'nom=A&prenom=B&email=a@b.mg' $B/adherents)"

T=$(jeton /adherents/nouveau)
verifie "POST invalide (champs vides, mauvais e-mail)" 422 "$(code -X POST -d "csrf=$T&nom=&prenom=B&email=pasunmail" $B/adherents)"
grep -q 'Le nom est obligatoire' "$O" && echo "OK      message précis sous le champ nom" || { echo "ÉCHEC   message d'erreur du nom absent"; ECHECS=$((ECHECS+1)); }

T=$(jeton /adherents/nouveau)
CODE=$(curl -s -D "$H" -o "$O" -w "%{http_code}" -b "$J" -c "$J" \
  -X POST -d "csrf=$T&nom=Test&prenom=Neo&email=$EMAIL_TEST&telephone=0341234567" \
  "$B/adherents")
verifie "POST valide -> redirection"              303 "$CODE"
NOUVEAU=$(awk 'tolower($1) == "location:" {
  gsub("\r", "", $2)
  sub(".*/adherents/", "", $2)
  print $2
}' "$H" | tail -n 1)
if ! [[ "$NOUVEAU" =~ ^[0-9]+$ ]]; then
  echo "ÉCHEC   impossible de récupérer l'identifiant créé depuis l'en-tête Location"
  rm -f "$J" "$O" "$H"
  exit 1
fi

verifie "Rejeu du même jeton refusé (double envoi)" 403 "$(code -X POST -d "csrf=$T&nom=Test&prenom=Neo&email=$EMAIL_TEST" "$B/adherents")"

# Le message flash du POST valide a pu être affiché par la page 403 ci-dessus : on en refait un propre.
T=$(jeton /adherents/nouveau)
verifie "E-mail déjà pris (casse différente)"     422 "$(code -X POST -d "csrf=$T&nom=Z&prenom=Z&email=$EMAIL_TEST_MAJ" "$B/adherents")"

verifie "Fiche du nouvel adhérent (id $NOUVEAU)"  200 "$(code $B/adherents/$NOUVEAU)"
verifie "Formulaire de modification"              200 "$(code $B/adherents/$NOUVEAU/modifier)"
T=$(jeton /adherents/$NOUVEAU/modifier)
verifie "Modification valide"                     303 "$(code -X POST -d "csrf=$T&nom=Modifie&prenom=Neo&email=$EMAIL_TEST" "$B/adherents/$NOUVEAU/modifier")"
code $B/adherents/$NOUVEAU > /dev/null
grep -q 'flash-succes' "$O" && echo "OK      message flash de succès affiché" || { echo "ÉCHEC   pas de message flash"; ECHECS=$((ECHECS+1)); }
code $B/adherents/$NOUVEAU > /dev/null
grep -q 'flash-succes' "$O" && { echo "ÉCHEC   le message flash est resté affiché"; ECHECS=$((ECHECS+1)); } || echo "OK      le message flash a disparu au rechargement"

verifie "Page de confirmation de suppression"     200 "$(code $B/adherents/$NOUVEAU/supprimer)"
verifie "Un GET ne supprime rien"                 200 "$(code $B/adherents/$NOUVEAU)"

T=$(jeton /adherents/nouveau)
verifie "Suppression refusée (livre non rendu)"   303 "$(code -X POST -d "csrf=$T" $B/adherents/1/supprimer)"
code $B/adherents/1 > /dev/null
grep -q 'flash-erreur' "$O" && echo "OK      message d'erreur affiché" || { echo "ÉCHEC   pas de message d'erreur"; ECHECS=$((ECHECS+1)); }

T=$(jeton /adherents/$NOUVEAU/supprimer)
verifie "Suppression valide"                      303 "$(code -X POST -d "csrf=$T" $B/adherents/$NOUVEAU/supprimer)"
verifie "Adhérent supprimé = 404"                 404 "$(code $B/adherents/$NOUVEAU)"

T=$(jeton /adherents/nouveau)
EMAIL_XSS="xss-test-$$@univ.example"
code -X POST --data-urlencode "csrf=$T" --data-urlencode 'nom=<b>x</b>' --data-urlencode 'prenom=P' --data-urlencode "email=$EMAIL_XSS" "$B/adherents" > /dev/null
code $B/adherents > /dev/null
grep -q '&lt;b&gt;x&lt;/b&gt;' "$O" && echo "OK      XSS : le HTML saisi est échappé" || { echo "ÉCHEC   XSS : HTML non échappé"; ECHECS=$((ECHECS+1)); }

echo; [ $ECHECS -eq 0 ] && echo "Tous les tests passent." || echo "$ECHECS test(s) en échec."
rm -f "$J" "$O" "$H"
