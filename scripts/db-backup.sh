#!/usr/bin/env bash
# Create a timestamped, gzipped MariaDB backup with 0600 permissions.
# Usage: ./scripts/db-backup.sh
set -euo pipefail

umask 077

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

# shellcheck source=scripts/lib/db-common.sh
source "$ROOT_DIR/scripts/lib/db-common.sh"

for arg in "$@"; do
  case "$arg" in
    -h|--help)
      echo "Usage: $(basename "$0")"
      echo "Dumps DB_NAME from the running mariadb container to backups/<DB_NAME>_YYYYMMDD-HHMMSS.sql.gz."
      exit 0
      ;;
    *)
      echo "Error: Unknown option '$arg'" >&2
      echo "Usage: $(basename "$0")" >&2
      exit 1
      ;;
  esac
done

load_env_file
: "${DB_NAME:?DB_NAME must be set in environment or .env}"
: "${DB_USER:?DB_USER must be set in environment or .env}"

resolve_compose_cmd

BACKUPS_DIR="${BACKUPS_DIR:-$ROOT_DIR/backups}"
mkdir -p "$BACKUPS_DIR"
chmod 700 "$BACKUPS_DIR"

timestamp="$(date +%Y%m%d-%H%M%S)"
backup_file="${BACKUPS_DIR}/${DB_NAME}_${timestamp}.sql.gz"
tmp_file="${backup_file}.tmp.$$"

cleanup() {
  rm -f "$tmp_file"
}
trap cleanup EXIT

"${COMPOSE_ARR[@]}" exec -T mariadb sh -c \
  'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb-dump --single-transaction --quick --default-character-set=utf8mb4 -u "$1" "$2"' \
  _ "$DB_USER" "$DB_NAME" | gzip -c > "$tmp_file"

chmod 600 "$tmp_file"
mv "$tmp_file" "$backup_file"
echo "Backup written: ${backup_file}"
