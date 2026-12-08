#!/usr/bin/env bash
# Usage : php database/init.php && php -S localhost:8000 -t public   (autre terminal)
#         bash docs/test-emprunts.sh
# Lance d'abord php database/init.php : le test suppose la base de démonstration intacte.
B=${1:-http://localhost:8000}; J=$(mktemp); O=$(mktemp); ECHECS=0
AUJ=$(date +%F)
DEMAIN=$(date -d "+1 day" +%F 2>/dev/null || date -v+1d +%F)
J10=$(date -d "+10 days" +%F 2>/dev/null || date -v+10d +%F)
J31=$(date -d "+31 days" +%F 2>/dev/null || date -v+31d +%F)
HIER=$(date -d "-1 day" +%F 2>/dev/null || date -v-1d +%F)

code() { curl -s -o "$O" -w "%{http_code}" -b "$J" -c "$J" "$@"; }
jeton() { curl -s -b "$J" -c "$J" "$B$1" | grep -o 'name="csrf" value="[a-f0-9]*"' | head -1 | sed 's/.*value="//;s/"//'; }
verifie() { if [ "$2" = "$3" ]; then echo "OK      $1 ($3)"; else echo "ÉCHEC   $1 : attendu $2, obtenu $3"; ECHECS=$((ECHECS+1)); fi; }
contient() { if grep -qF -- "$2" "$O"; then echo "OK      $1"; else echo "ÉCHEC   $1 (texte absent : $2)"; ECHECS=$((ECHECS+1)); fi; }
absent() { if grep -qF -- "$2" "$O"; then echo "ÉCHEC   $1 (texte présent : $2)"; ECHECS=$((ECHECS+1)); else echo "OK      $1"; fi; }
# pret CARTE LIVRE DATE -> code HTTP (jeton neuf à chaque fois)
pret() { local t; t=$(jeton /emprunts/nouveau); code -X POST --data-urlencode "csrf=$t" --data-urlencode "carte=$1" --data-urlencode "livre=$2" --data-urlencode "date_retour_prevue=$3" $B/emprunts; }

echo "== Pages et accès"
verifie "Liste"                                  200 "$(code $B/emprunts)"
contient "Onglets avec compteurs"                "En retard ("
verifie "Filtre en retard"                       200 "$(code "$B/emprunts?statut=retard")"
contient "3 prêts en retard dans la démo"        "En retard (3)"
verifie "Filtre inconnu ignoré"                  200 "$(code "$B/emprunts?statut=n-importe-quoi")"
verifie "Page très grande ramenée à la dernière" 200 "$(code "$B/emprunts?page=999")"
verifie "Détail"                                 200 "$(code $B/emprunts/1)"
verifie "Identifiant inexistant"                 404 "$(code $B/emprunts/9999)"
verifie "Identifiant non numérique"              404 "$(code $B/emprunts/abc)"
verifie "Formulaire de prêt"                     200 "$(code $B/emprunts/nouveau)"
contient "Date par défaut proposée (14 jours)"   "value=\"$(date -d "+14 days" +%F 2>/dev/null || date -v+14d +%F)\""
verifie "POST sans jeton CSRF refusé"            403 "$(code -X POST -d 'carte=C0012&livre=10' $B/emprunts)"
verifie "Retour sans jeton CSRF refusé"          403 "$(code -X POST $B/emprunts/1/retour)"

echo "== Règles de prêt (chaque refus = 422 + message sous le champ)"
verifie "Champs vides"                           422 "$(pret '' '' '')"
contient "Carte obligatoire"                     "Le numéro de carte est obligatoire."
contient "Livre obligatoire"                     "ISBN du livre."
contient "Date obligatoire"                      "La date de retour est obligatoire."
verifie "Carte mal formée"                       422 "$(pret 'XYZ' 10 $J10)"
contient "Format de carte expliqué"              "de la forme C0001"
verifie "Carte inconnue"                         422 "$(pret C9999 10 $J10)"
contient "Carte inconnue expliquée"              "Aucun adhérent avec la carte C9999"
verifie "Adhérent désactivé"                     422 "$(pret C0015 10 $J10)"
contient "Désactivé expliqué"                    "désactivé"
verifie "Adhérent avec un retard"                422 "$(pret C0002 10 $J10)"
contient "Retard expliqué"                       "livre en retard"
verifie "Livre inexistant"                       422 "$(pret C0012 9999 $J10)"
verifie "Livre sans exemplaire (id 12)"          422 "$(pret C0012 12 $J10)"
contient "Plus d'exemplaire expliqué"            "exemplaire disponible"
verifie "Livre tout emprunté (id 3)"             422 "$(pret C0012 3 $J10)"
verifie "Livre non numérique"                    422 "$(pret C0012 abc $J10)"
verifie "Déjà ce livre en cours (C0004, livre 16)" 422 "$(pret C0004 16 $J10)"
contient "Déjà emprunté expliqué"                "déjà ce livre"
verifie "Date aujourd'hui refusée"               422 "$(pret C0012 10 $AUJ)"
verifie "Date passée refusée"                    422 "$(pret C0012 10 $HIER)"
verifie "Date au-delà de 30 jours refusée"       422 "$(pret C0012 10 $J31)"
contient "Durée maximale expliquée"              "30 jours au maximum"
verifie "Date mal formée"                        422 "$(pret C0012 10 '12/12/2026')"
contient "Saisie conservée après erreur"         'value="C0012"'

echo "== Création, ISBN, limite de 3, dernier exemplaire"
verifie "Prêt valide (livre par ISBN)"           303 "$(pret C0012 9782000000010 $J10)"
verifie "Redirection vers le détail"             200 "$(code -L -b $J $B/emprunts)"
verifie "Prêt 2 (livre 13)"                      303 "$(pret C0012 13 $J10)"
verifie "Prêt 3 (livre 20, dernier exemplaire)"  303 "$(pret C0012 20 $J10)"
verifie "4e prêt refusé (limite de 3)"           422 "$(pret C0012 22 $J10)"
contient "Limite expliquée"                      "Limite atteinte"
verifie "Livre 20 n'a plus d'exemplaire pour C0011" 422 "$(pret C0011 20 $J10)"
contient "Indisponibilité expliquée"             "exemplaire disponible"

T=$(jeton /emprunts/nouveau)
verifie "Prêt valide (C0011, livre 22)"          303 "$(code -X POST -d "csrf=$T&carte=C0011&livre=22&date_retour_prevue=$J10" $B/emprunts)"
verifie "Rejeu du même jeton refusé"             403 "$(code -X POST -d "csrf=$T&carte=C0011&livre=22&date_retour_prevue=$J10" $B/emprunts)"

echo "== Retour"
ID=$(curl -s -b $J -c $J "$B/emprunts?statut=en_cours" | grep -o '/emprunts/[0-9]*' | sed 's#/emprunts/##' | sort -n | tail -1)
verifie "Détail du dernier prêt"                 200 "$(code $B/emprunts/$ID)"
contient "Bouton de retour présent"              "Enregistrer le retour"
T=$(jeton /emprunts/$ID)
verifie "Retour valide -> redirection"           303 "$(code -X POST -d "csrf=$T" $B/emprunts/$ID/retour)"
verifie "Détail après retour"                    200 "$(code $B/emprunts/$ID)"
contient "Message de succès affiché"             "Retour enregistré"
absent "Plus de bouton de retour"                "Enregistrer le retour"
T=$(jeton /emprunts/nouveau)
verifie "Second retour -> redirection"           303 "$(code -X POST -d "csrf=$T" $B/emprunts/$ID/retour)"
verifie "Message après second retour"            200 "$(code $B/emprunts/$ID)"
contient "Déjà rendu signalé"                    "déjà été rendu"
verifie "Livre redevenu disponible (C0011 reprend le livre 22)" 303 "$(pret C0011 22 $J10)"

echo "== Intégration avec les adhérents"
verifie "Historique de C0012 (id 12)"            200 "$(code $B/adherents/12)"
contient "Livre emprunté visible dans l'historique" "Le Petit Prince"

echo
if [ "$ECHECS" -eq 0 ]; then echo "Tous les tests passent."; else echo "$ECHECS test(s) en échec."; exit 1; fi
