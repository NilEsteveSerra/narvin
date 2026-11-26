#!/usr/bin/env bash
# One-off production schema initialization for Zen Cart (without zc_install).
# Usage: ./scripts/db-init-prod.sh [--force]
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

# shellcheck source=scripts/lib/db-common.sh
source "$ROOT_DIR/scripts/lib/db-common.sh"

to_hex() {
  local hex
  hex="$(printf '%s' "$1" | od -An -tx1 | tr -d ' \t\n\r')"
  if [[ -z "$hex" || ! "$hex" =~ ^[0-9a-fA-F]+$ ]]; then
    echo "Error: Failed to hex-encode SQL parameter safely." >&2
    exit 1
  fi
  printf '%s' "$hex"
}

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

ZC_ADMIN_USER="${ZC_ADMIN_USER-narvin_admin}"
admin_user_lower="$(printf '%s' "$ZC_ADMIN_USER" | tr '[:upper:]' '[:lower:]')"
if [[ -z "${ZC_ADMIN_USER//[[:space:]]/}" || "$admin_user_lower" == "admin" ]]; then
  echo "Error: ZC_ADMIN_USER must be non-empty and must not be 'Admin' or 'admin'." >&2
  exit 1
fi
if [[ "${#ZC_ADMIN_USER}" -gt 32 ]]; then
  echo "Error: ZC_ADMIN_USER must be at most 32 characters." >&2
  exit 1
fi

ZC_ADMIN_EMAIL="${ZC_ADMIN_EMAIL-${ACME_EMAIL:-admin@example.com}}"
admin_email_lower="$(printf '%s' "$ZC_ADMIN_EMAIL" | tr '[:upper:]' '[:lower:]')"
if [[ -z "${ZC_ADMIN_EMAIL//[[:space:]]/}" || "$admin_email_lower" == "admin@localhost" ]]; then
  echo "Error: ZC_ADMIN_EMAIL must be non-empty and must not be 'admin@localhost'." >&2
  exit 1
fi

INSTALL_SQL_DIR="zencart/zc_install/sql/install"
SQL_FILES=(
  "${INSTALL_SQL_DIR}/mysql_zencart.sql"
  "${INSTALL_SQL_DIR}/mysql_utf8.sql"
  "${INSTALL_SQL_DIR}/zero_dates_cleanup.sql"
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

generated_pw=false
admin_pass=""
admin_pass_hash=""

if [[ -n "${ZC_ADMIN_PASS_HASH:-}" ]]; then
  admin_pass_hash="$ZC_ADMIN_PASS_HASH"
else
  pw_file="${ZC_ADMIN_PASSWORD_FILE:-${SECRETS_DIR:-./secrets}/zc_admin_password.txt}"
  if [[ -r "$pw_file" && -s "$pw_file" ]]; then
    admin_pass="$(tr -d '\r\n' < "$pw_file")"
  fi
  if [[ -z "$admin_pass" ]]; then
    admin_pass="$(openssl rand -base64 24 | tr -d '\n')"
    generated_pw=true
  fi

  if command -v php >/dev/null 2>&1; then
    admin_pass_hash="$(printf '%s' "$admin_pass" | php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);')"
  else
    admin_pass_hash="$(printf '%s' "$admin_pass" | "${COMPOSE_ARR[@]}" exec -T zencart php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);')"
  fi
  admin_pass_hash="$(printf '%s' "$admin_pass_hash" | tr -d '\r\n')"
fi

if [[ -z "$admin_pass_hash" ]]; then
  echo "Error: Failed to obtain or generate admin password hash." >&2
  exit 1
fi

for sql_file in "${SQL_FILES[@]}"; do
  echo "Importing ${sql_file} into '${DB_NAME}'..."
  sed 's/ENGINE=MyISAM/ENGINE=InnoDB/g' "$sql_file" | "${COMPOSE_ARR[@]}" exec -T mariadb sh -c \
    'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb --default-character-set=utf8mb4 -u "$1" "$2"' \
    _ "$DB_USER" "$DB_NAME"
done

admin_user_hex="$(to_hex "$ZC_ADMIN_USER")"
admin_email_hex="$(to_hex "$ZC_ADMIN_EMAIL")"
admin_pass_hex="$(to_hex "$admin_pass_hash")"

echo "Configuring production admin account and hardened store defaults..."
"${COMPOSE_ARR[@]}" exec -T mariadb sh -c \
  'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb --default-character-set=utf8mb4 -u "$1" "$2"' \
  _ "$DB_USER" "$DB_NAME" <<EOF
UPDATE admin
SET admin_name = CAST(UNHEX('${admin_user_hex}') AS CHAR),
    admin_email = CAST(UNHEX('${admin_email_hex}') AS CHAR),
    admin_pass = CAST(UNHEX('${admin_pass_hex}') AS CHAR),
    pwd_last_change_date = NOW(),
    reset_token = ''
WHERE admin_id = 1;

UPDATE configuration
SET configuration_value = '/var/www/html/cache'
WHERE configuration_key = 'SESSION_WRITE_DIRECTORY';

UPDATE configuration
SET configuration_value = 'smtpauth'
WHERE configuration_key = 'EMAIL_TRANSPORT';

UPDATE configuration
SET configuration_value = '1:1',
    last_modified = NOW()
WHERE configuration_key = 'SSLPWSTATUSCHECK';

UPDATE configuration
SET configuration_value = CAST(UNHEX('${admin_email_hex}') AS CHAR)
WHERE configuration_key IN ('STORE_OWNER_EMAIL_ADDRESS', 'EMAIL_FROM');
EOF

echo "Production schema initialization complete for '${DB_NAME}'."
if [[ "$generated_pw" == "true" ]]; then
  echo "ONE-TIME ADMIN CREDENTIALS NOTICE:"
  echo "  Admin username : ${ZC_ADMIN_USER}"
  echo "  Admin password : ${admin_pass}"
  echo "Save this password now and change it immediately after your first login."
fi
