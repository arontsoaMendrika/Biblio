#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000/api/v2}"
TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/biblio-api-v2.XXXXXX")"
CREATED_ID=""
DELETED=0

cleanup() {
    if [[ -n "$CREATED_ID" && "$DELETED" -eq 0 ]]; then
        curl --silent --show-error --output /dev/null \
            --request DELETE "$BASE_URL/adherents/$CREATED_ID" || true
    fi
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

fail() {
    printf 'ÉCHEC : %s\n' "$1" >&2
    exit 1
}

for command_name in curl php; do
    command -v "$command_name" >/dev/null 2>&1 ||
        fail "la commande '$command_name' est requise"
done

request() {
    local name="$1"
    local method="$2"
    local url="$3"
    local payload="${4-}"
    local body_file="$TMP_DIR/$name.json"
    local header_file="$TMP_DIR/$name.headers"

    if [[ "$#" -eq 4 ]]; then
        HTTP_STATUS="$(curl --silent --show-error \
            --output "$body_file" --dump-header "$header_file" \
            --write-out '%{http_code}' --request "$method" \
            --header 'Accept: application/json' \
            --header 'Content-Type: application/json' \
            --data "$payload" "$url")"
    else
        HTTP_STATUS="$(curl --silent --show-error \
            --output "$body_file" --dump-header "$header_file" \
            --write-out '%{http_code}' --request "$method" \
            --header 'Accept: application/json' "$url")"
    fi
}

expect_status() {
    local expected="$1"
    local label="$2"
    local body_file="$TMP_DIR/$label.json"

    if [[ "$HTTP_STATUS" != "$expected" ]]; then
        printf 'ÉCHEC : %s — attendu HTTP %s, reçu HTTP %s\n' \
            "$label" "$expected" "$HTTP_STATUS" >&2
        if [[ -f "$body_file" ]]; then
            cat "$body_file" >&2
            printf '\n' >&2
        fi
        exit 1
    fi
}

expect_json_content_type() {
    grep -Eiq '^Content-Type:[[:space:]]*application/json' \
        "$TMP_DIR/$1.headers" ||
        fail "$1 — Content-Type application/json absent"
}

assert_json() {
    local body_file="$1"
    local shape="$2"
    local argument="${3-}"
    local expected_id="${4-}"

    php -r '
    $json = json_decode(file_get_contents($argv[1]), true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($json)) {
        fwrite(STDERR, "corps JSON invalide\n");
        exit(1);
    }

    $shape = $argv[2];
    if ($shape === "list") {
        $ok = isset($json["data"], $json["meta"])
            && is_array($json["data"])
            && is_array($json["meta"])
            && isset($json["meta"]["page"], $json["meta"]["limite"], $json["meta"]["total"])
            && count($json["data"]) <= (int) $json["meta"]["limite"];
    } elseif ($shape === "filter") {
        $needle = mb_strtolower($argv[3]);
        $ok = isset($json["data"], $json["meta"])
            && is_array($json["data"])
            && is_array($json["meta"])
            && count($json["data"]) > 0;
        $found = false;
        foreach (($json["data"] ?? []) as $item) {
            $identity = $item["identite"] ?? [];
            $haystack = mb_strtolower(
                (string) ($identity["nom"] ?? "") . " "
                . (string) ($identity["prenom"] ?? "") . " "
                . (string) ($item["carte"] ?? "")
            );
            if (mb_strpos($haystack, $needle) === false) {
                $ok = false;
            }
            if (mb_strpos($haystack, $needle) !== false) {
                $found = true;
            }
        }
        $ok = $ok && $found;
    } elseif ($shape === "detail") {
        $person = $json["data"] ?? null;
        $ok = is_array($person)
            && isset($person["id"], $person["carte"], $person["identite"]["nom"],
                     $person["identite"]["prenom"], $person["date_adhesion"])
            && $person["identite"]["nom"] === $argv[3];
    } elseif ($shape === "not-found") {
        $ok = isset($json["erreur"]["code"])
            && $json["erreur"]["code"] === "NON_TROUVE";
    } elseif ($shape === "validation") {
        $fields = $json["erreur"]["champs"] ?? null;
        $ok = isset($json["erreur"]["code"])
            && $json["erreur"]["code"] === "VALIDATION"
            && is_array($fields)
            && count($fields) > 0;
    } elseif ($shape === "created") {
        $person = $json["data"] ?? null;
        $ok = is_array($person)
            && isset($person["id"], $person["identite"]["nom"])
            && $person["identite"]["nom"] === $argv[3]
            && ctype_digit((string) $person["id"])
            && (string) $person["id"] === $argv[4];
    } else {
        $ok = false;
    }

    if (!$ok) {
        fwrite(STDERR, "forme de réponse inattendue pour " . $shape . "\n");
        exit(1);
    }
    ' "$body_file" "$shape" "$argument" "$expected_id"
}

extract_created_id() {
    php -r '
    $json = json_decode(file_get_contents($argv[1]), true);
    $id = $json["data"]["id"] ?? $json["id"] ?? null;
    if (!ctype_digit((string) $id)) {
        $headers = file_get_contents($argv[2]);
        if (preg_match("/^Location:\\s*\\/api\\/v2\\/adherents\\/([0-9]+)\\s*$/im", $headers, $matches)) {
            $id = $matches[1];
        }
    }
    if (!ctype_digit((string) $id)) {
        fwrite(STDERR, "id du nouvel adhérent absent\n");
        exit(1);
    }
    echo $id;
    ' "$1" "$2"
}

expect_location() {
    grep -Eiq "^Location:[[:space:]]*/api/v2/adherents/${CREATED_ID}([[:space:]]|$)" \
        "$TMP_DIR/create.headers" ||
        fail 'POST — en-tête Location absent ou incorrect'
}

suffix="$(date +%s)$$"
test_name="TestQA${suffix}"
test_email="api-v2-${suffix}@example.test"
valid_payload="$(printf '{"nom":"%s","prenom":"V2","email":"%s","telephone":""}' \
    "$test_name" "$test_email")"

# Créer un adhérent de test pour avoir des données déterministes pour le filtre,
# la lecture et la suppression, sans dépendre des identifiants de la base seedée.
request create POST "$BASE_URL/adherents" "$valid_payload"
expect_status 201 create
expect_json_content_type create
CREATED_ID="$(extract_created_id "$TMP_DIR/create.json" "$TMP_DIR/create.headers")"
assert_json "$TMP_DIR/create.json" created "$test_name" "$CREATED_ID"
expect_location
printf 'OK : POST v2 crée l’adhérent (201, id=%s)\n' "$CREATED_ID"

request list GET "$BASE_URL/adherents?page=1&limite=10"
expect_status 200 list
expect_json_content_type list
assert_json "$TMP_DIR/list.json" list
printf 'OK : GET liste v2 paginée (200)\n'

request filter GET "$BASE_URL/adherents?page=1&limite=10&q=$test_name"
expect_status 200 filter
expect_json_content_type filter
assert_json "$TMP_DIR/filter.json" filter "$test_name"
printf 'OK : GET filtre q v2 (200)\n'

request detail GET "$BASE_URL/adherents/$CREATED_ID"
expect_status 200 detail
expect_json_content_type detail
assert_json "$TMP_DIR/detail.json" detail "$test_name"
printf 'OK : GET adhérent v2 (200)\n'

request missing GET "$BASE_URL/adherents/2147483647"
expect_status 404 missing
expect_json_content_type missing
assert_json "$TMP_DIR/missing.json" not-found
printf 'OK : GET identifiant inexistant (404)\n'

invalid_payload='{"nom":"","prenom":"","email":"adresse-invalide","telephone":"x"}'
request validation POST "$BASE_URL/adherents" "$invalid_payload"
expect_status 400 validation
expect_json_content_type validation
assert_json "$TMP_DIR/validation.json" validation
printf 'OK : POST invalide avec détails de validation (400)\n'

request delete DELETE "$BASE_URL/adherents/$CREATED_ID"
expect_status 204 delete
[[ ! -s "$TMP_DIR/delete.json" ]] ||
    fail 'DELETE — une réponse 204 ne doit pas avoir de corps'
DELETED=1
printf 'OK : DELETE adhérent de test (204, corps vide)\n'

printf 'Tous les tests v2 ont réussi.\n'
