#!/usr/bin/env bash
# One-off production schema initialization for Zen Cart (without zc_install).
# Usage: ./scripts/db-init-prod.sh [--force]
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

# shellcheck source=scripts/lib/db-common.sh
source "$ROOT_DIR/scripts/lib/db-common.sh"

FORCE=false
for arg in "$@"; do
  case "$arg" in
    --force)
      FORCE=true
      ;;
    -h|--help)
      echo "Usage: $(basename "$0") [--force]"
      echo "Initializes Zen Cart schema in DB_NAME using the running mariadb container."
      echo "Refuses to overwrite if tables already exist unless --force is supplied."
      exit 0
      ;;
    *)
      echo "Error: Unknown option '$arg'" >&2
      echo "Usage: $(basename "$0") [--force]" >&2
      exit 1
      ;;
  esac
done

load_env_file
: "${DB_NAME:?DB_NAME must be set in environment or .env}"
: "${DB_USER:?DB_USER must be set in environment or .env}"

SQL_FILES=(
  "zencart/zc_install/sql/install/mysql_zencart.sql"
  "zencart/zc_install/sql/install/mysql_utf8.sql"
  "zencart/zc_install/sql/install/zero_dates_cleanup.sql"
)

for sql_file in "${SQL_FILES[@]}"; do
  if [[ ! -f "$sql_file" ]]; then
    echo "Error: Missing SQL file: $sql_file" >&2
    exit 1
  fi
done

resolve_compose_cmd

table_count="$(
  "${COMPOSE_ARR[@]}" exec -T mariadb sh -c \
    'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb -N -s -u "$1" "$2" -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE();"' \
    _ "$DB_USER" "$DB_NAME"
)"
table_count="${table_count//[[:space:]]/}"

if [[ ! "$table_count" =~ ^[0-9]+$ ]]; then
  echo "Error: Unexpected table count response from MariaDB: '$table_count'" >&2
  exit 1
fi

if [[ "$table_count" -gt 0 && "$FORCE" != "true" ]]; then
  echo "Refusing to initialize database '${DB_NAME}': found ${table_count} existing table(s). Re-run with --force to overwrite." >&2
  exit 1
fi

for sql_file in "${SQL_FILES[@]}"; do
  echo "Importing ${sql_file} into '${DB_NAME}'..."
  "${COMPOSE_ARR[@]}" exec -T mariadb sh -c \
    'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb --default-character-set=utf8mb4 -u "$1" "$2"' \
    _ "$DB_USER" "$DB_NAME" < "$sql_file"
done

echo "Production schema initialization complete for '${DB_NAME}'."
