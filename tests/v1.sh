#!/usr/bin/env bash
# Non-régression de la v1 : garde le code et le corps de chaque appel dans un dossier.
#   php db/init.php --fresh && bash tests/v1.sh /tmp/v1-avant
#   php db/init.php --fresh && bash tests/v1.sh /tmp/v1-apres
#   diff -r /tmp/v1-avant /tmp/v1-apres

BASE=${BASE:-http://127.0.0.1:8000}
SORTIE=${1:?Dossier de sortie, ex : /tmp/v1-avant}
mkdir -p "$SORTIE"
JAR=$(mktemp)

TOKEN=$(curl -s -c "$JAR" -b "$JAR" "$BASE/login" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | cut -d'"' -f4)
curl -s -o /dev/null -c "$JAR" -b "$JAR" --data-urlencode "csrf_token=$TOKEN" \
	-d "email=gestionnaire@taxi-brousse.mg&password=password123" "$BASE/login"

appel() {
	curl -s -b "$JAR" -X "$2" -o "$SORTIE/$1.corps" -w '%{http_code}\n' \
		-H 'Content-Type: application/json' ${4:+-d "$4"} "$BASE/api/v1$3" > "$SORTIE/$1.code"
	sed -i -E 's/"(created_at|updated_at)":"[^"]*"/"\1":"-"/g' "$SORTIE/$1.corps"
	echo "$1 : $(cat "$SORTIE/$1.code")"
}

appel 1-liste          GET    /reservations
appel 2-une            GET    /reservations/1
appel 3-inconnue       GET    /reservations/99999
appel 4-creation       POST   /reservations '{"id_customer":2,"date_depart":"2027-01-10 08:00","lignes":[{"id_product":1,"quantite":2}]}'
appel 5-invalide       POST   /reservations '{"id_customer":"","date_depart":"hier","lignes":[]}'
appel 6-json-casse     POST   /reservations '{pas du json'
appel 7-modification   PUT    /reservations/8 '{"id_customer":2,"date_depart":"2027-01-10 08:00","lignes":[{"id_product":1,"quantite":3}]}'
appel 8-suppression    DELETE /reservations/5
appel 9-deja-supprimee DELETE /reservations/5
appel 10-route-inconnue GET   /inconnu

rm -f "$JAR"
