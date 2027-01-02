#!/usr/bin/env bash
# Saves the logs of the running test stack to dev/local/server-logs/.
# CI runs this after a failed suite, before down.sh deletes the stack.
#
#   osticket.log      Apache access log (arrival, process, duration in
#                     microseconds, status) and PHP errors
#   db.log, mail.log  container output
#   db-slow.txt       statements that took longer than a second, with lock time
#   db-state.txt      open database connections right now
set -euo pipefail
DEV="$(cd "$(dirname "$0")" && pwd)"
CRED="$DEV/local/credentials.env"
OUT="$DEV/local/server-logs"
COMPOSE=(docker compose --env-file "$CRED" -f "$DEV/docker-compose.yml")
[ -f "$DEV/local/compose.override.yml" ] && COMPOSE+=(-f "$DEV/local/compose.override.yml")
mkdir -p "$OUT"

for service in osticket db mail; do
  # MariaDB prints its generated root password on first start.
  "${COMPOSE[@]}" logs --no-color --no-log-prefix --timestamps "$service" 2>&1 \
    | sed '/GENERATED ROOT PASSWORD/d' > "$OUT/$service.log"
done

"${COMPOSE[@]}" exec -T db sh -c 'cat /var/lib/mysql/slow.log' > "$OUT/db-slow.txt" 2>&1 || true
# The single quotes are intended: the container expands its own variables.
# shellcheck disable=SC2016
"${COMPOSE[@]}" exec -T db sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -e "SHOW FULL PROCESSLIST"' \
  > "$OUT/db-state.txt" 2>&1 || true

echo "Logs saved to $OUT"
