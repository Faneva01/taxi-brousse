#!/usr/bin/env bash
# Test des droits : chaque page est appelée avec chaque rôle, on compare le code HTTP.
# À lancer sur une base de démonstration (php db/init.php --fresh), serveur démarré :
#   php -S 127.0.0.1:8000 -t public      puis      bash tests/droits.sh
# Aucune donnée n'est modifiée : les POST testés doivent tous être refusés.

BASE=${BASE:-http://127.0.0.1:8000}
MDP=password123
DIR=$(mktemp -d)
ERREURS=0

# Connexion d'un rôle : cookies dans $DIR/<role>
connexion() {
	local role=$1 email=$2 jar="$DIR/$1"
	local token
	token=$(curl -s -c "$jar" -b "$jar" "$BASE/login" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | cut -d'"' -f4)
	curl -s -o /dev/null -c "$jar" -b "$jar" --data-urlencode "csrf_token=$token" \
		--data-urlencode "email=$email" --data-urlencode "password=$MDP" "$BASE/login"
	# Jeton CSRF de la session, pour les POST forgés
	curl -s -c "$jar" -b "$jar" "$BASE/profil" | grep -o 'name="csrf_token" value="[^"]*"' | head -1 | cut -d'"' -f4 > "$jar.csrf"
}

# verifier <rôle> <GET|POST> <adresse> <code attendu> [données POST]
# Le code attendu « 3xx » accepte toute redirection (vers /login pour un anonyme).
verifier() {
	local role=$1 methode=$2 url=$3 attendu=$4 donnees=$5 jar="$DIR/$1" code
	if [ "$methode" = POST ]; then
		code=$(curl -s -o /dev/null -w '%{http_code}' -c "$jar" -b "$jar" \
			--data-urlencode "csrf_token=$(cat "$jar.csrf" 2>/dev/null)" ${donnees:+-d "$donnees"} "$BASE$url")
	else
		code=$(curl -s -o /dev/null -w '%{http_code}' -c "$jar" -b "$jar" "$BASE$url")
	fi
	if [ "$code" = "$attendu" ] || { [ "$attendu" = 3xx ] && [[ "$code" == 3* ]]; }; then
		printf '  ok    %-12s %-4s %-40s %s\n' "$role" "$methode" "$url" "$code"
	else
		printf '  ÉCHEC %-12s %-4s %-40s %s (attendu %s)\n' "$role" "$methode" "$url" "$code" "$attendu"
		ERREURS=$((ERREURS + 1))
	fi
}

touch "$DIR/anonyme"
connexion utilisateur  utilisateur@taxi-brousse.mg
connexion gestionnaire gestionnaire@taxi-brousse.mg
connexion admin        admin@taxi-brousse.mg

# adresse : codes attendus pour anonyme, utilisateur, gestionnaire, admin
PAGES=(
	"/                           3xx 200 200 200"
	"/profil                     3xx 200 200 200"
	"/clients                    3xx 200 200 200"
	"/clients/nouveau            3xx 200 200 200"
	"/clients/1                  3xx 200 200 200"
	"/clients/1/modifier         3xx 200 200 200"
	"/clients/1/supprimer        3xx 403 200 200"
	"/trajets                    3xx 200 200 200"
	"/trajets/nouveau            3xx 403 200 200"
	"/trajets/1                  3xx 200 200 200"
	"/trajets/1/modifier         3xx 403 200 200"
	"/trajets/1/supprimer        3xx 403 200 200"
	"/reservations               3xx 200 200 200"
	"/reservations/nouveau       3xx 200 200 200"
	"/reservations/1             3xx 200 200 200"
	"/reservations/3             3xx 403 200 200"
	"/reservations/1/supprimer   3xx 403 200 200"
	"/corbeille                  3xx 403 403 200"
	"/admin/utilisateurs         3xx 403 403 200"
	"/admin/journal              3xx 403 403 200"
)

echo "Pages (GET)"
for ligne in "${PAGES[@]}"; do
	read -r url a u g ad <<< "$ligne"
	verifier anonyme      GET "$url" "$a"
	verifier utilisateur  GET "$url" "$u"
	verifier gestionnaire GET "$url" "$g"
	verifier admin        GET "$url" "$ad"
done

echo "Actions forgées (POST avec un jeton CSRF valide) : toutes refusées"
verifier anonyme      POST /profil/preferences              3xx "langue=mg"
verifier utilisateur  POST /trajets                          403 "code=X"
verifier utilisateur  POST /clients/1/supprimer              403
verifier utilisateur  POST /reservations/1/statut            403 "action=terminer"
verifier utilisateur  POST /reservations/3/statut            403 "action=annuler"
verifier utilisateur  POST /corbeille/clients/1/restaurer    403
verifier gestionnaire POST /corbeille/clients/1/supprimer    403
verifier gestionnaire POST /admin/utilisateurs/3/role        403 "id_role=1"

rm -rf "$DIR"
echo
if [ $ERREURS -eq 0 ]; then echo "Tous les tests de droits sont réussis."; else echo "$ERREURS test(s) en échec."; exit 1; fi
