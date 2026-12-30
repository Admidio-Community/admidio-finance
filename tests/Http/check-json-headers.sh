#!/usr/bin/env bash
# EN: Test response headers over loopback HTTP; no production data or services.
# DE: Antwort-Header per lokalem HTTP testen; keine Produktivdaten oder -dienste.
set -euo pipefail

test_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
tmp="$(mktemp -d)"
base='http://127.0.0.1:8123/response.php'
server_pid=''
cleanup() {
    if [[ -n "$server_pid" ]]; then
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
    rm -rf -- "$tmp"
}
trap cleanup EXIT

php -S 127.0.0.1:8123 -t "$test_dir" >"$tmp/server.log" 2>&1 &
server_pid=$!
ready=0
for attempt in $(seq 1 30); do
    if ! kill -0 "$server_pid" 2>/dev/null; then
        cat "$tmp/server.log"
        exit 1
    fi
    if curl --noproxy '*' --silent --fail --max-time 2 "$base?mode=list" >/dev/null 2>&1; then
        ready=1
        break
    fi
    sleep 1
done
[[ "$ready" == 1 ]] || { cat "$tmp/server.log"; exit 1; }

check_json() {
    local mode="$1" expected="$2" query="$3"
    curl --noproxy '*' --fail --silent --show-error --max-time 5 \
        --dump-header "$tmp/headers" --output "$tmp/body" "$base?mode=$mode$query"
    tr -d '\r' <"$tmp/headers" >"$tmp/headers-clean"
    grep -Eiq '^Content-Type: application/json; charset=utf-8$' "$tmp/headers-clean"
    grep -Eiq '^X-Content-Type-Options: nosniff$' "$tmp/headers-clean"
    php -r '$data = json_decode(file_get_contents($argv[1]), true, 512, JSON_THROW_ON_ERROR);
        if (($data["status"] ?? null) !== $argv[2]) { exit(1); }' "$tmp/body" "$expected"
    printf '%s: %s – HTTP headers verified / HTTP-Header geprüft\n' "$mode" "$expected"
}

for mode in fee_save payment_save; do
    check_json "$mode" success ''
    check_json "$mode" error '&error=1'
done

curl --noproxy '*' --fail --silent --show-error --max-time 5 \
    --dump-header "$tmp/headers" --output "$tmp/body" "$base?mode=list"
tr -d '\r' <"$tmp/headers" >"$tmp/headers-clean"
grep -Eiq '^Content-Type: text/html(;|$)' "$tmp/headers-clean"
if grep -Eiq '^X-Content-Type-Options:' "$tmp/headers-clean"; then
    echo 'Unexpected header on HTML response / Unerwarteter Header bei HTML-Antwort'
    exit 1
fi
printf 'Non-JSON response unchanged / HTML-Antwort unverändert\n'
