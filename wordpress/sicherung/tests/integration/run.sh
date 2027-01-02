#!/usr/bin/env bash
# Integration test: starts a private MariaDB/MySQL server in a temporary
# folder (socket only, no TCP port), runs integration.php and stops the
# server again. Needs mariadbd (or mysqld), mariadb-install-db and php.
#
# Usage: bash tests/integration/run.sh              (engine + installer)
#        SIC_WP_CORE=/pfad/zu/wordpress bash tests/integration/run.sh wp-smoke.php
#        (Plugin in einem echten WordPress; Kern z. B. aus dem
#        Composer-Paket johnpbloch/wordpress-core)
set -euo pipefail
SCRIPT="${1:-integration.php}"

HERE="$(cd "$(dirname "$0")" && pwd)"
BASE="${SICHERUNG_TEST_TMP:-${TMPDIR:-/tmp}}"
TMP="$(mktemp -d "$BASE/sicherung-it-XXXXXX")"
DBDIR="$TMP/db"
SOCK="$TMP/mysql.sock"
ME="$(id -un)"

SERVER="$(command -v mariadbd || command -v mysqld || true)"
INSTALL="$(command -v mariadb-install-db || command -v mysql_install_db || true)"
CLIENT="$(command -v mariadb || command -v mysql || true)"
if [ -z "$SERVER" ] || [ -z "$INSTALL" ] || [ -z "$CLIENT" ]; then
	echo "MariaDB/MySQL ist nicht installiert – Integrationstest übersprungen." >&2
	exit 3
fi

DBPID=""
cleanup() {
	if [ -n "$DBPID" ] && kill -0 "$DBPID" 2>/dev/null; then
		kill "$DBPID" 2>/dev/null || true
		wait "$DBPID" 2>/dev/null || true
	fi
	rm -rf "$TMP"
}
trap cleanup EXIT

mkdir -p "$DBDIR"
"$INSTALL" --no-defaults --datadir="$DBDIR" --user="$ME" --auth-root-authentication-method=normal --skip-test-db >"$TMP/install.log" 2>&1
"$SERVER" --no-defaults --datadir="$DBDIR" --socket="$SOCK" --skip-networking \
	--pid-file="$TMP/mysqld.pid" --log-error="$TMP/mysqld.err" --user="$ME" \
	--innodb-buffer-pool-size=64M --max-allowed-packet=16M &
DBPID=$!

for _ in $(seq 1 120); do
	if [ -S "$SOCK" ] && "$CLIENT" --no-defaults -S "$SOCK" -uroot -e 'SELECT 1' >/dev/null 2>&1; then
		break
	fi
	sleep 0.5
done
"$CLIENT" --no-defaults -S "$SOCK" -uroot -e 'SELECT VERSION()'

SIC_SOCKET="$SOCK" SIC_TMP="$TMP/work" SIC_WP_CORE="${SIC_WP_CORE:-}" php -d memory_limit=512M "$HERE/$SCRIPT"
