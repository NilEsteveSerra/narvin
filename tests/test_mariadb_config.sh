#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

fail() {
  echo "FAIL: $*" >&2
  exit 1
}

pass() {
  echo "PASS: $*"
}

file_mode() {
  local path="$1"
  if stat -f '%Lp' "$path" >/dev/null 2>&1; then
    stat -f '%Lp' "$path"
  else
    stat -c '%a' "$path"
  fi
}

# 1. Verify hardened MariaDB config (POSIX ERE [[:space:]])
CNF="infra/mariadb/conf.d/zencart.cnf"
[[ -f "$CNF" ]] || fail "Missing $CNF"
grep -qE '^[[:space:]]*\[mysqld\][[:space:]]*$' "$CNF" || fail "$CNF missing [mysqld] section"
grep -qE '^[[:space:]]*character-set-server[[:space:]]*=[[:space:]]*utf8mb4[[:space:]]*$' "$CNF" || fail "$CNF missing character-set-server = utf8mb4"
grep -qE '^[[:space:]]*collation-server[[:space:]]*=[[:space:]]*utf8mb4_unicode_ci[[:space:]]*$' "$CNF" || fail "$CNF missing collation-server = utf8mb4_unicode_ci"
grep -qE '^[[:space:]]*local_infile[[:space:]]*=[[:space:]]*0[[:space:]]*$' "$CNF" || fail "$CNF missing local_infile = 0"
grep -qE '^[[:space:]]*skip-name-resolve[[:space:]]*$' "$CNF" || fail "$CNF missing skip-name-resolve"
grep -qE '^[[:space:]]*symbolic-links[[:space:]]*=[[:space:]]*0[[:space:]]*$' "$CNF" || fail "$CNF missing symbolic-links = 0"
grep -qE '^[[:space:]]*innodb_file_per_table[[:space:]]*=[[:space:]]*1[[:space:]]*$' "$CNF" || fail "$CNF missing innodb_file_per_table = 1"
grep -qE '^[[:space:]]*sql_mode[[:space:]]*=[[:space:]]*STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION[[:space:]]*$' "$CNF" || fail "$CNF missing Zen Cart compatible sql_mode"
pass "$CNF defines all required MariaDB hardening and charset directives"

# 2. Verify scripts exist, are executable, and pass bash -n
[[ -f scripts/lib/db-common.sh ]] || fail "Missing scripts/lib/db-common.sh"
bash -n scripts/lib/db-common.sh || fail "Syntax error in scripts/lib/db-common.sh"
grep -qF 'docker-compose version' scripts/lib/db-common.sh && grep -qF 'version 2\.' scripts/lib/db-common.sh || fail "scripts/lib/db-common.sh must verify standalone docker-compose is v2"

for script in scripts/db-init-prod.sh scripts/db-backup.sh; do
  [[ -f "$script" ]] || fail "Missing $script"
  [[ -x "$script" ]] || fail "$script is not executable"
  bash -n "$script" || fail "Syntax error in $script"
done
pass "scripts/lib/db-common.sh, scripts/db-init-prod.sh, and scripts/db-backup.sh pass syntax and permission checks"

# 3. Verify no plaintext passwords or host-side password CLI flags
for script in scripts/db-init-prod.sh scripts/db-backup.sh; do
  grep -q 'MYSQL_PWD=.*cat /run/secrets/db_app_password' "$script" || fail "$script must set MYSQL_PWD from /run/secrets/db_app_password inside container"
  if grep -qE -- '(--password=|-p[^[:space:]a-zA-Z]|-p[[:space:]]+[^"$])' "$script"; then
    fail "$script must not pass password literals via CLI flags"
  fi
done
pass "Neither script embeds plaintext passwords or passes password flags on host CLI"

# 4. Behavioral tests with mocked COMPOSE_CMD
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

MOCK_COMPOSE="$TMP_DIR/mock-compose.sh"
LOG_FILE="$TMP_DIR/compose-calls.log"
SQL_CAPTURE="$TMP_DIR/captured-sql.sql"

cat > "$MOCK_COMPOSE" <<'EOF'
#!/usr/bin/env bash
set -euo pipefail

echo "ARGS: $*" >> "${MOCK_LOG_FILE}"

# Detect table count query vs zencart php hash vs mariadb-dump vs SQL import
if [[ "$*" == *"information_schema.tables"* ]]; then
  echo "${MOCK_TABLE_COUNT:-0}"
  exit 0
fi

if [[ "$*" == *"zencart"* && "$*" == *"password_hash"* ]]; then
  pw="$(cat)"
  if [[ -z "$pw" ]]; then
    echo "Empty password passed to password_hash" >&2
    exit 1
  fi
  printf '%s' '$2y$10$mockedhashvalue00000000000000000000000000000000000000'
  exit 0
fi

if [[ "$*" == *"mariadb-dump"* ]]; then
  if [[ "$*" != *"--single-transaction"* || "$*" != *"--quick"* ]]; then
    echo "Missing --single-transaction or --quick in mariadb-dump invocation" >&2
    exit 1
  fi
  echo "-- mock dump for ${DB_NAME:-unknown}"
  echo "SELECT 1;"
  exit 0
fi

# SQL import: capture stdin and record byte count
tmp_in="$(mktemp)"
cat > "$tmp_in"
bytes="$(wc -c < "$tmp_in" | tr -d ' ')"
echo "STDIN_BYTES: ${bytes}" >> "${MOCK_LOG_FILE}"
if [[ -n "${MOCK_SQL_CAPTURE:-}" ]]; then
  cat "$tmp_in" >> "${MOCK_SQL_CAPTURE}"
  printf '\n-- END_STREAM\n' >> "${MOCK_SQL_CAPTURE}"
fi
rm -f "$tmp_in"
EOF
chmod +x "$MOCK_COMPOSE"

# 4a. Reject default/weak ZC_ADMIN_USER ('Admin', 'admin') and 'admin@localhost' email
for bad_user in "Admin" "admin" "ADMIN" ""; do
  set +e
  bad_out="$(
    DB_NAME="zencart_test" \
    DB_USER="zencart_app" \
    ZC_ADMIN_USER="$bad_user" \
    COMPOSE_CMD="$MOCK_COMPOSE" \
    MOCK_LOG_FILE="$LOG_FILE" \
    MOCK_TABLE_COUNT=0 \
    bash scripts/db-init-prod.sh 2>&1
  )"
  bad_rc=$?
  set -e
  [[ "$bad_rc" -ne 0 ]] || fail "db-init-prod.sh should reject ZC_ADMIN_USER='$bad_user'"
  echo "$bad_out" | grep -qi "ZC_ADMIN_USER" || fail "Expected ZC_ADMIN_USER error for '$bad_user', got: $bad_out"
done

for bad_email in "admin@localhost" "ADMIN@LOCALHOST" ""; do
  set +e
  bad_out="$(
    DB_NAME="zencart_test" \
    DB_USER="zencart_app" \
    ZC_ADMIN_EMAIL="$bad_email" \
    COMPOSE_CMD="$MOCK_COMPOSE" \
    MOCK_LOG_FILE="$LOG_FILE" \
    MOCK_TABLE_COUNT=0 \
    bash scripts/db-init-prod.sh 2>&1
  )"
  bad_rc=$?
  set -e
  [[ "$bad_rc" -ne 0 ]] || fail "db-init-prod.sh should reject ZC_ADMIN_EMAIL='$bad_email'"
  echo "$bad_out" | grep -qi "ZC_ADMIN_EMAIL" || fail "Expected ZC_ADMIN_EMAIL error for '$bad_email', got: $bad_out"
done
pass "db-init-prod.sh rejects empty/default Admin/admin usernames and admin@localhost email"

# 4b. Review Focus #1: table_count=5 without --force MUST fail with clear refusal message
: > "$LOG_FILE"
: > "$SQL_CAPTURE"
set +e
refusal_out="$(
  DB_NAME="zencart_test" \
  DB_USER="zencart_app" \
  COMPOSE_CMD="$MOCK_COMPOSE" \
  MOCK_LOG_FILE="$LOG_FILE" \
  MOCK_SQL_CAPTURE="$SQL_CAPTURE" \
  MOCK_TABLE_COUNT=5 \
  bash scripts/db-init-prod.sh 2>&1
)"
refusal_rc=$?
set -e

[[ "$refusal_rc" -ne 0 ]] || fail "db-init-prod.sh should exit non-zero when table_count=5 without --force"
echo "$refusal_out" | grep -qiE '(refus|abort|already|non-empty|force)' || fail "Expected clear refusal message, got: $refusal_out"
if grep -q "STDIN_BYTES:" "$LOG_FILE"; then
  fail "db-init-prod.sh imported SQL despite table_count=5 and no --force"
fi
pass "db-init-prod.sh refuses import when table_count=5 without --force"

# 4c. table_count=5 WITH --force MUST proceed, convert MyISAM->InnoDB, and apply post-import hardening
: > "$LOG_FILE"
: > "$SQL_CAPTURE"
force_out="$(
  DB_NAME="zencart_test" \
  DB_USER="zencart_app" \
  SECRETS_DIR="$TMP_DIR/nonexistent_secrets" \
  ACME_EMAIL="ops@example.com" \
  COMPOSE_CMD="$MOCK_COMPOSE" \
  MOCK_LOG_FILE="$LOG_FILE" \
  MOCK_SQL_CAPTURE="$SQL_CAPTURE" \
  MOCK_TABLE_COUNT=5 \
  bash scripts/db-init-prod.sh --force 2>&1
)"

echo "$force_out" | grep -q "narvin_admin" || fail "Expected one-time notice with default ZC_ADMIN_USER narvin_admin when auto-generating password, got: $force_out"

import_count="$(grep -c '^STDIN_BYTES:' "$LOG_FILE" || true)"
[[ "$import_count" -eq 4 ]] || fail "Expected 4 SQL streams (3 files + post-import hardening) with --force, got $import_count"

expected_bytes=(
  "$(wc -c < zencart/zc_install/sql/install/mysql_zencart.sql | tr -d ' ')"
  "$(wc -c < zencart/zc_install/sql/install/mysql_utf8.sql | tr -d ' ')"
  "$(wc -c < zencart/zc_install/sql/install/zero_dates_cleanup.sql | tr -d ' ')"
)
actual_bytes=()
while IFS= read -r line; do
  actual_bytes+=("${line#STDIN_BYTES: }")
done < <(grep '^STDIN_BYTES:' "$LOG_FILE")

for i in 0 1 2; do
  [[ "${actual_bytes[$i]}" == "${expected_bytes[$i]}" ]] || fail "SQL import #$((i+1)) byte count mismatch: got ${actual_bytes[$i]}, expected ${expected_bytes[$i]}"
done
[[ "${actual_bytes[3]}" -gt 0 ]] || fail "Expected non-empty post-import hardening SQL stream"

if grep -qi 'ENGINE=MyISAM' "$SQL_CAPTURE"; then
  fail "db-init-prod.sh sent ENGINE=MyISAM to mariadb instead of converting to ENGINE=InnoDB"
fi
grep -q 'ENGINE=InnoDB' "$SQL_CAPTURE" || fail "db-init-prod.sh did not emit ENGINE=InnoDB"

python3 - "$SQL_CAPTURE" "narvin_admin" "ops@example.com" <<'PY'
import re, sys

sql_path, expected_user, expected_email = sys.argv[1:4]
sql = open(sql_path, "r", encoding="utf-8", errors="replace").read()

post = sql.split("-- END_STREAM")[-2]
assert "UPDATE admin" in post and "WHERE admin_id = 1" in post, f"Missing admin_id=1 update in:\n{post}"
assert "pwd_last_change_date = NOW()" in post, f"Missing pwd_last_change_date = NOW() in:\n{post}"
assert "reset_token = ''" in post, f"Missing reset_token = '' in:\n{post}"
assert "SESSION_WRITE_DIRECTORY" in post and "'/var/www/html/cache'" in post, f"Missing SESSION_WRITE_DIRECTORY update in:\n{post}"
assert "EMAIL_TRANSPORT" in post and "'smtpauth'" in post, f"Missing EMAIL_TRANSPORT update in:\n{post}"
assert "SSLPWSTATUSCHECK" in post and "'1:1'" in post, f"Missing SSLPWSTATUSCHECK update in:\n{post}"
assert "STORE_OWNER_EMAIL_ADDRESS" in post and "EMAIL_FROM" in post, f"Missing STORE_OWNER_EMAIL_ADDRESS/EMAIL_FROM update in:\n{post}"

unhex_vals = [bytes.fromhex(h).decode("utf-8") for h in re.findall(r"UNHEX\('([0-9a-fA-F]+)'\)", post)]
assert expected_user in unhex_vals, f"Expected decoded admin_name '{expected_user}' in {unhex_vals}"
assert expected_email in unhex_vals, f"Expected decoded admin_email '{expected_email}' in {unhex_vals}"
assert any(v.startswith(("$2y$", "$2a$", "$argon2")) for v in unhex_vals), (
    f"Expected bcrypt/Argon2 password hash in UNHEX values, got: {unhex_vals}"
)
PY
pass "db-init-prod.sh --force converts MyISAM->InnoDB and sends post-import admin + config hardening SQL"

# 4d. table_count=0 without --force MUST proceed with ZC_ADMIN_PASSWORD_FILE and custom ZC_ADMIN_USER
: > "$LOG_FILE"
: > "$SQL_CAPTURE"
TEST_ADMIN_PW_FILE="$TMP_DIR/zc_admin_pw.txt"
printf 'CustomStrongPass!99\n' > "$TEST_ADMIN_PW_FILE"
chmod 0600 "$TEST_ADMIN_PW_FILE"

DB_NAME="zencart_test" \
DB_USER="zencart_app" \
ZC_ADMIN_USER="store_boss" \
ZC_ADMIN_EMAIL="boss@shop.example.com" \
ZC_ADMIN_PASSWORD_FILE="$TEST_ADMIN_PW_FILE" \
COMPOSE_CMD="$MOCK_COMPOSE" \
MOCK_LOG_FILE="$LOG_FILE" \
MOCK_SQL_CAPTURE="$SQL_CAPTURE" \
MOCK_TABLE_COUNT=0 \
bash scripts/db-init-prod.sh

import_count_zero="$(grep -c '^STDIN_BYTES:' "$LOG_FILE" || true)"
[[ "$import_count_zero" -eq 4 ]] || fail "Expected 4 SQL streams when table_count=0, got $import_count_zero"

python3 - "$SQL_CAPTURE" "store_boss" "boss@shop.example.com" <<'PY'
import re, sys

sql = open(sys.argv[1], "r", encoding="utf-8", errors="replace").read()
post = sql.split("-- END_STREAM")[-2]
unhex_vals = [bytes.fromhex(h).decode("utf-8") for h in re.findall(r"UNHEX\('([0-9a-fA-F]+)'\)", post)]
assert "store_boss" in unhex_vals, f"Expected store_boss in {unhex_vals}"
assert "boss@shop.example.com" in unhex_vals, f"Expected boss@shop.example.com in {unhex_vals}"
assert any(v.startswith(("$2y$", "$2a$", "$argon2")) for v in unhex_vals), f"Expected hashed password in {unhex_vals}"
assert "CustomStrongPass!99" not in sql, "Plaintext admin password must never appear in SQL"
PY
pass "db-init-prod.sh proceeds cleanly when table_count=0 with custom ZC_ADMIN_USER and ZC_ADMIN_PASSWORD_FILE"

# 4e. Verify ZC_ADMIN_PASS_HASH override and COMPOSE_CMD zencart php fallback (when php is absent on host)
: > "$LOG_FILE"
: > "$SQL_CAPTURE"
DB_NAME="zencart_test" \
DB_USER="zencart_app" \
ZC_ADMIN_USER="hash_admin" \
ZC_ADMIN_EMAIL="hash@shop.example.com" \
ZC_ADMIN_PASS_HASH='$2y$10$precomputedhash0000000000000000000000000000000000000' \
COMPOSE_CMD="$MOCK_COMPOSE" \
MOCK_LOG_FILE="$LOG_FILE" \
MOCK_SQL_CAPTURE="$SQL_CAPTURE" \
MOCK_TABLE_COUNT=0 \
bash scripts/db-init-prod.sh

python3 - "$SQL_CAPTURE" <<'PY'
import re, sys
sql = open(sys.argv[1], "r", encoding="utf-8", errors="replace").read()
post = sql.split("-- END_STREAM")[-2]
unhex_vals = [bytes.fromhex(h).decode("utf-8") for h in re.findall(r"UNHEX\('([0-9a-fA-F]+)'\)", post)]
assert "$2y$10$precomputedhash0000000000000000000000000000000000000" in unhex_vals
PY

php_dir="$(dirname "$(command -v php 2>/dev/null || echo /none)")"
if [[ "$php_dir" != "/usr/bin" && "$php_dir" != "/bin" ]]; then
  : > "$LOG_FILE"
  : > "$SQL_CAPTURE"
  PATH="/usr/bin:/bin" \
  DB_NAME="zencart_test" \
  DB_USER="zencart_app" \
  ZC_ADMIN_USER="container_hash_admin" \
  ZC_ADMIN_EMAIL="c@shop.example.com" \
  ZC_ADMIN_PASSWORD_FILE="$TEST_ADMIN_PW_FILE" \
  COMPOSE_CMD="$MOCK_COMPOSE" \
  MOCK_LOG_FILE="$LOG_FILE" \
  MOCK_SQL_CAPTURE="$SQL_CAPTURE" \
  MOCK_TABLE_COUNT=0 \
  /bin/bash scripts/db-init-prod.sh

  grep -q "exec -T zencart php -r" "$LOG_FILE" || fail "Expected fallback to COMPOSE_CMD exec -T zencart php -r when php not on host"
  grep -q 'UNHEX' "$SQL_CAPTURE" || fail "Expected UNHEX SQL updates from fallback path"
fi
pass "db-init-prod.sh supports ZC_ADMIN_PASS_HASH and zencart container PHP fallback"

# 5. Behavioral test for scripts/db-backup.sh
: > "$LOG_FILE"
TEST_BACKUPS_DIR="$TMP_DIR/backups"
DB_NAME="zencart_test" \
DB_USER="zencart_app" \
BACKUPS_DIR="$TEST_BACKUPS_DIR" \
COMPOSE_CMD="$MOCK_COMPOSE" \
MOCK_LOG_FILE="$LOG_FILE" \
bash scripts/db-backup.sh

[[ -d "$TEST_BACKUPS_DIR" ]] || fail "db-backup.sh did not create backups directory"
[[ "$(file_mode "$TEST_BACKUPS_DIR")" == "700" ]] || fail "Expected mode 700 on backups dir, got $(file_mode "$TEST_BACKUPS_DIR")"

shopt -s nullglob
dump_files=("$TEST_BACKUPS_DIR"/zencart_test_*.sql.gz)
shopt -u nullglob
[[ "${#dump_files[@]}" -eq 1 ]] || fail "Expected 1 backup file matching zencart_test_*.sql.gz, found ${#dump_files[@]}"

dump_file="${dump_files[0]}"
[[ "$(basename "$dump_file")" =~ ^zencart_test_[0-9]{8}-[0-9]{6}\.sql\.gz$ ]] || fail "Unexpected backup filename: $(basename "$dump_file")"
[[ "$(file_mode "$dump_file")" == "600" ]] || fail "Expected mode 600 on backup file, got $(file_mode "$dump_file")"
gzip -t "$dump_file" || fail "Backup file is not valid gzip"
gzip -dc "$dump_file" | grep -q "SELECT 1;" || fail "Backup file missing expected SQL content"
pass "db-backup.sh creates 0600 gzipped dump in 0700 backups directory"

# 6. .env loading respects already-exported environment variables
TEST_ENV_FILE="$TMP_DIR/.env"
cat > "$TEST_ENV_FILE" <<'EOF'
# comment line
DB_NAME=from_dotenv
DB_USER="user_from_dotenv"
EOF

: > "$LOG_FILE"
TEST_ENV_BACKUPS="$TMP_DIR/backups-env"
env -u DB_NAME -u DB_USER \
  ENV_FILE="$TEST_ENV_FILE" \
  BACKUPS_DIR="$TEST_ENV_BACKUPS" \
  COMPOSE_CMD="$MOCK_COMPOSE" \
  MOCK_LOG_FILE="$LOG_FILE" \
  bash scripts/db-backup.sh

shopt -s nullglob
env_dumps=("$TEST_ENV_BACKUPS"/from_dotenv_*.sql.gz)
shopt -u nullglob
[[ "${#env_dumps[@]}" -eq 1 ]] || fail "Expected backup using DB_NAME=from_dotenv from .env"
grep -q "user_from_dotenv" "$LOG_FILE" || fail "Expected DB_USER=user_from_dotenv from .env"

: > "$LOG_FILE"
TEST_ENV_OVERRIDE_BACKUPS="$TMP_DIR/backups-env-override"
DB_NAME="exported_db" \
DB_USER="exported_user" \
ENV_FILE="$TEST_ENV_FILE" \
BACKUPS_DIR="$TEST_ENV_OVERRIDE_BACKUPS" \
COMPOSE_CMD="$MOCK_COMPOSE" \
MOCK_LOG_FILE="$LOG_FILE" \
bash scripts/db-backup.sh

shopt -s nullglob
override_dumps=("$TEST_ENV_OVERRIDE_BACKUPS"/exported_db_*.sql.gz)
shopt -u nullglob
[[ "${#override_dumps[@]}" -eq 1 ]] || fail "Exported DB_NAME should not be overridden by .env"
grep -q "exported_user" "$LOG_FILE" || fail "Exported DB_USER should not be overridden by .env"
pass ".env loading reads defaults and preserves already-exported environment variables"

# 7. db-backup.sh cleans up temporary files on mariadb-dump failure
FAIL_COMPOSE="$TMP_DIR/fail-compose.sh"
cat > "$FAIL_COMPOSE" <<'EOF'
#!/usr/bin/env bash
exit 1
EOF
chmod +x "$FAIL_COMPOSE"

FAIL_BACKUPS="$TMP_DIR/backups-fail"
set +e
DB_NAME="zencart_fail" \
DB_USER="zencart_app" \
BACKUPS_DIR="$FAIL_BACKUPS" \
COMPOSE_CMD="$FAIL_COMPOSE" \
bash scripts/db-backup.sh 2>/dev/null
fail_rc=$?
set -e

[[ "$fail_rc" -ne 0 ]] || fail "db-backup.sh should exit non-zero when mariadb-dump fails"
if [[ -n "$(ls -A "$FAIL_BACKUPS")" ]]; then
  fail "db-backup.sh left partial/temp files behind after failure: $(ls -A "$FAIL_BACKUPS")"
fi
pass "db-backup.sh cleans up temp artifacts on failure"

echo "ALL MARIADB CONFIG AND SCRIPT TESTS PASSED"
