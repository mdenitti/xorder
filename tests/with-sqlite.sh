#!/usr/bin/env bash
# Draait de volledige smoke-tests tegen een lokale SQLite in een tijdelijke kopie van de repo (raakt je eigen database niet aan).
# Server op :8789.
set -euo pipefail
SRC="$(cd "$(dirname "$0")/.." && pwd)"
TMP="$(mktemp -d)"
PORT="${XORDER_SMOKE_PORT:-8789}"
SERVER_PID=""
cleanup() { [[ -n "$SERVER_PID" ]] && kill "$SERVER_PID" 2>/dev/null || true; rm -rf "$TMP"; }
trap cleanup EXIT

rsync -a --exclude '.git' --exclude '.superpowers' --exclude 'dist' --exclude 'mcp-crashcourse' \
    --exclude 'config/config.php' --exclude 'storage/*.sqlite*' "$SRC/" "$TMP/"
mkdir -p "$TMP/storage"

(cd "$TMP" && php bin/seed.php)
cd "$TMP"
php -S "127.0.0.1:$PORT" -t public >/dev/null 2>&1 &
SERVER_PID=$!
disown
for _ in $(seq 1 30); do curl -s -o /dev/null "http://127.0.0.1:$PORT/login" && break; sleep 0.2; done

php tests/smoke.php "http://127.0.0.1:$PORT"
