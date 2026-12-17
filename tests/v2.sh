#!/usr/bin/env bash
# Tests de l'API v2 : liste, filtre, lecture, 404, création, erreurs, modification, suppression.
# Sur une base de démonstration (php db/init.php --fresh), serveur démarré :
#   php -S 127.0.0.1:8000 -t public      puis      bash tests/v2.sh
# Crée une réservation puis la supprime (suppression logique).

BASE=${BASE:-http://127.0.0.1:8000}
API="$BASE/api/v2/reservations"
MDP=password123
DIR=$(mktemp -d)
JAR="$DIR/cookies"
ERREURS=0

jeton() { curl -s -c "$JAR" -b "$JAR" "$BASE$1" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | cut -d'"' -f4; }

# appel <arguments curl> : code dans $CODE, corps dans $CORPS, en-têtes dans $DIR/entetes
appel() {
	CODE=$(curl -s -c "$JAR" -b "$JAR" -D "$DIR/entetes" -o "$DIR/corps" -w '%{http_code}' "$@")
	CORPS=$(cat "$DIR/corps")
}

# verifier <libellé> <code attendu> [texte attendu dans le corps]
verifier() {
	if [ "$CODE" = "$2" ] && { [ -z "$3" ] || [[ "$CORPS" == *"$3"* ]]; }; then
		printf '  ok    %-45s %s\n' "$1" "$CODE"
	else
		printf '  ÉCHEC %-45s %s (attendu %s %s)\n        %s\n' "$1" "$CODE" "$2" "$3" "${CORPS:0:300}"
		ERREURS=$((ERREURS + 1))
	fi
}

json() { appel -X "$1" -H 'Content-Type: application/json' -d "$3" "$2"; }

appel "$API"
verifier "sans connexion" 401 '"code":"NON_AUTHENTIFIE"'

curl -s -o /dev/null -c "$JAR" -b "$JAR" --data-urlencode "csrf_token=$(jeton /login)" \
	--data-urlencode "email=admin@taxi-brousse.mg" --data-urlencode "password=$MDP" "$BASE/login"

appel "$API?page=1&limite=2"
verifier "liste paginée" 200 '"meta":{"page":1,"limite":2,'
verifier "nouveaux noms de champs" 200 '"date_heure_depart"'
verifier "montant avec devise" 200 '"devise":"MGA"'

appel "$API?statut=2&limite=100"
verifier "filtre par statut" 200 '"data":['
if grep -q '"id_statut":[134]' "$DIR/corps"; then
	echo "  ÉCHEC le filtre laisse passer d'autres statuts"; ERREURS=$((ERREURS + 1))
fi

appel "$API?statut=abc"
verifier "filtre invalide" 400 '"champs":{"statut"'

appel "$API/1"
verifier "un élément" 200 '"lines":['

appel "$API/99999"
verifier "élément inexistant" 404 '"code":"INTROUVABLE"'

DEPART=$(date -d '+45 days' '+%Y-%m-%d 08:00')
VALIDE="{\"id_customer\":1,\"date_heure_depart\":\"$DEPART\",\"lines\":[{\"product\":1,\"quantite\":1}]}"

json POST "$API" '{"id_customer":999,"date_heure_depart":"2020-01-01 08:00","lines":[]}'
verifier "création invalide" 400 '"code":"VALIDATION"'
verifier "détail par champ" 400 '"champs":{"id_customer"'
verifier "champ au nom v2" 400 '"date_heure_depart"'

json POST "$API" '{pas du json'
verifier "JSON illisible" 400 '"code":"JSON_INVALIDE"'

json POST "$API" "$VALIDE"
verifier "création" 201 '"reference":"RES-'
ID=$(grep -i '^Location:' "$DIR/entetes" | tr -d '\r' | grep -o '[0-9]*$')
if [ -z "$ID" ]; then echo "  ÉCHEC pas d'en-tête Location"; exit 1; fi

json PUT "$API/$ID" "${VALIDE/\"quantite\":1/\"quantite\":2}"
verifier "modification" 200 '"quantite":2'

appel -X DELETE "$API/$ID"
verifier "suppression refusée (non annulée)" 409 '"code":"CONFLIT"'

# L'annulation passe par le site : l'API n'a pas de route pour changer le statut
curl -s -o /dev/null -c "$JAR" -b "$JAR" --data-urlencode "csrf_token=$(jeton /profil)" \
	--data-urlencode "action=annuler" "$BASE/reservations/$ID/statut"

appel -X DELETE "$API/$ID"
verifier "suppression" 204
appel "$API/$ID"
verifier "lecture après suppression" 404

rm -rf "$DIR"
echo
if [ $ERREURS -eq 0 ]; then echo "Tous les tests de la v2 sont réussis."; else echo "$ERREURS test(s) en échec."; exit 1; fi
