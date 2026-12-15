#!/bin/bash
#
# Test de non-régression de l'API v1 : ses réponses ne doivent pas changer d'un octet.
#
#   bash tests/v1.sh               compare la v1 à la référence (code de sortie 1 si une réponse change)
#   bash tests/v1.sh --reference   enregistre les réponses actuelles comme référence
#
# La référence fournie vient du commit 938fda4, le dernier avant la v2. Ne la réenregistrez pas pour
# faire passer un test : un échec signifie qu'un client de la v1 verrait une différence.
#
# Base SQLite jetable et serveur lancé par le script : base.db n'est pas touché.
# Chaque fichier contient le corps de la réponse, puis le code HTTP et le type de contenu.

RACINE=$(cd "$(dirname "$0")/.." && pwd)
REFERENCE="$RACINE/tests/v1_reference"
TMP=$(mktemp -d)
SERVEUR=
trap '[ -n "$SERVEUR" ] && kill "$SERVEUR" 2>/dev/null; rm -rf "$TMP"' EXIT

php -r '$db = new PDO("sqlite:" . $argv[1]);
	$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
	$db->exec(file_get_contents($argv[2] . "/schema.sql"));
	$db->exec(file_get_contents($argv[2] . "/seed.sql"));' "$TMP/test.db" "$RACINE" || exit 2

PORT=$(php -r '$s = stream_socket_server("tcp://127.0.0.1:0"); echo substr(strrchr(stream_socket_get_name($s, false), ":"), 1);')
BASE=http://127.0.0.1:$PORT/api/v1
VETVET_DB="$TMP/test.db" php -S "127.0.0.1:$PORT" -t "$RACINE/public" >"$TMP/serveur.log" 2>&1 &
SERVEUR=$!
if ! curl -s -o /dev/null --retry 50 --retry-delay 0 --retry-max-time 10 --retry-connrefused "$BASE/commandes"; then
	echo "Le serveur de test n'a pas démarré :"
	cat "$TMP/serveur.log"
	exit 2
fi

mkdir "$TMP/reponses"
appel() { # nom du fichier, puis arguments de curl
	local nom=$1
	shift
	curl -s -w '\n%{http_code} %{content_type}\n' -H 'Content-Type: application/json' "$@" >"$TMP/reponses/$nom"
}

# L'ordre compte : les écritures modifient la base de test
appel 01_liste.txt              "$BASE/commandes"
appel 02_une.txt                "$BASE/commandes/1"
appel 03_introuvable.txt        "$BASE/commandes/99999"
appel 04_route_inconnue.txt     "$BASE/inconnu"
appel 05_creation.txt           -X POST -d '{"customer_id":1,"user_id":4,"prix_total":15000,"statut":"draft"}' "$BASE/commandes"
appel 06_validation_client.txt  -X POST -d '{"customer_id":"","prix_total":-5}' "$BASE/commandes"
appel 07_validation_montant.txt -X POST -d '{"customer_id":1,"user_id":4,"prix_total":-5}' "$BASE/commandes"
appel 08_validation_statut.txt  -X POST -d '{"customer_id":1,"user_id":4,"prix_total":5,"statut":"inconnu"}' "$BASE/commandes"
appel 09_modification.txt       -X PUT -d '{"customer_id":1,"prix_total":18000,"statut":"validated"}' "$BASE/commandes/2"
appel 10_modifiee.txt           "$BASE/commandes/2"
appel 11_modif_introuvable.txt  -X PUT -d '{"customer_id":1,"prix_total":18000,"statut":"validated"}' "$BASE/commandes/99999"
appel 12_suppression.txt        -X DELETE "$BASE/commandes/3"
appel 13_supprimee.txt          "$BASE/commandes/3"
appel 14_suppr_introuvable.txt  -X DELETE "$BASE/commandes/99999"
# Un client v1 (formulaire HTML, par exemple) peut envoyer ses nombres sous forme de texte
appel 15_creation_texte.txt     -X POST -d '{"customer_id":"1","user_id":"4","prix_total":"15000"}' "$BASE/commandes"

if [ "$1" = "--reference" ]; then
	rm -rf "$REFERENCE"
	cp -r "$TMP/reponses" "$REFERENCE"
	echo "Référence enregistrée dans tests/v1_reference."
	exit 0
fi
if [ ! -d "$REFERENCE" ]; then
	echo "Aucune référence. Lancez d'abord : bash tests/v1.sh --reference"
	exit 2
fi

echecs=0
for fichier in "$TMP"/reponses/*; do
	nom=$(basename "$fichier")
	if diff "$REFERENCE/$nom" "$fichier" >"$TMP/diff" 2>&1; then
		echo "  OK    $nom"
	else
		echo "  ÉCHEC $nom (< référence, > réponse actuelle)"
		cut -c1-300 "$TMP/diff"
		echecs=$((echecs + 1))
	fi
done

echo
if [ "$echecs" -gt 0 ]; then
	echo "$echecs réponse(s) de la v1 ont changé."
	exit 1
fi
echo "La v1 n'a pas changé."
