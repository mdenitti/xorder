#!/usr/bin/env bash
# Draait de volledige smoke-tests tegen een lokale MySQL, zonder je eigen config/config.php of SQLite aan te raken.
# Kopieert de repo naar een tijdelijke map met een MySQL-config (database xorder_smoke), seed die en start een server op :8788.
set -euo pipefail
SRC="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
PORT="${XORDER_SMOKE_PORT:-8788}"
DB="${XORDER_SMOKE_DB:-xorder_smoke}"
SERVER_PID=""
cleanup() { [[ -n "$SERVER_PID" ]] && kill "$SERVER_PID" 2>/dev/null || true; rm -rf "$TMP"; }
trap cleanup EXIT

rsync -a --exclude '.git' --exclude '.superpowers' --exclude 'dist' --exclude 'mcp-crashcourse' \
    --exclude 'config/config.php' --exclude 'storage/*.sqlite*' "$SRC/" "$TMP/"
mkdir -p "$TMP/storage"

mysql -h127.0.0.1 -uroot -e "DROP DATABASE IF EXISTS \`$DB\`; CREATE DATABASE \`$DB\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

(cd "$TMP" && DBNAME="$DB" php -r '
$c = require "config/config.example.php";
$c["db"] = ["driver" => "mysql", "host" => "127.0.0.1", "port" => 3306, "database" => getenv("DBNAME"), "username" => "root", "password" => "", "charset" => "utf8mb4"];
file_put_contents("config/config.php", "<?php return " . var_export($c, true) . ";");
')

(cd "$TMP" && php bin/seed.php)
cd "$TMP"
php -S "127.0.0.1:$PORT" -t public >/dev/null 2>&1 &
SERVER_PID=$!
disown
for _ in $(seq 1 30); do curl -s -o /dev/null "http://127.0.0.1:$PORT/login" && break; sleep 0.2; done

php tests/smoke.php "http://127.0.0.1:$PORT"
