#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

DEV_PROJECT="narvin-test-dev"
PROD_PROJECT="narvin-test-prod"
HTTP_PORT="${E2E_HTTP_PORT:-18080}"
HTTPS_PORT="${E2E_HTTPS_PORT:-18443}"
DEV_DB_PORT="${E2E_DEV_DB_PORT:-13306}"
DEV_ADMINER_PORT="${E2E_DEV_ADMINER_PORT:-18081}"
ZC_ADMIN_DIR="narvin_ctrl_9x"
E2E_DB_NAME="zencart"
E2E_DB_USER="zencart_app"

TMP_DIR="$(mktemp -d)"
TEMP_HOST_FILES=()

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

if [[ "$TMP_DIR" == *[[:space:]]* ]]; then
  fail "Temporary directory path must not contain whitespace: $TMP_DIR"
fi

# Detect Compose CLI (docker compose plugin vs standalone docker-compose v2)
COMPOSE_ARR=()
COMPOSE_STR=""
if command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then
  COMPOSE_ARR=(docker compose)
  COMPOSE_STR="docker compose"
elif command -v docker-compose >/dev/null 2>&1 && docker-compose version 2>/dev/null | grep -qE '(v2\.|version 2\.)'; then
  COMPOSE_ARR=(docker-compose)
  COMPOSE_STR="docker-compose"
else
  fail "Neither 'docker compose' nor standalone 'docker-compose' v2 is available"
fi

for req_cmd in curl python3 git; do
  command -v "$req_cmd" >/dev/null 2>&1 || fail "Required command not found: $req_cmd"
done

SECRETS_DIR="$TMP_DIR/secrets"
DEV_ENV="$TMP_DIR/.env.dev"
PROD_ENV="$TMP_DIR/.env.prod"
PROD_CADDYFILE="$TMP_DIR/Caddyfile.prod.e2e"
PROD_OVERRIDE="$TMP_DIR/compose.prod.e2e.yaml"

compose_dev() {
  SECRETS_DIR="$SECRETS_DIR" "${COMPOSE_ARR[@]}" \
    -p "$DEV_PROJECT" \
    --env-file "$DEV_ENV" \
    -f compose.yaml \
    -f compose.dev.yaml \
    "$@"
}

compose_prod() {
  SECRETS_DIR="$SECRETS_DIR" "${COMPOSE_ARR[@]}" \
    -p "$PROD_PROJECT" \
    --env-file "$PROD_ENV" \
    -f compose.yaml \
    -f compose.prod.yaml \
    -f "$PROD_OVERRIDE" \
    "$@"
}

cleanup() {
  set +e
  if [[ ${#TEMP_HOST_FILES[@]} -gt 0 ]]; then
    rm -f "${TEMP_HOST_FILES[@]}"
  fi
  if [[ -f "$DEV_ENV" ]]; then
    compose_dev down -v --remove-orphans >/dev/null 2>&1
  fi
  if [[ -f "$PROD_ENV" && -f "$PROD_OVERRIDE" ]]; then
    compose_prod down -v --remove-orphans >/dev/null 2>&1
  fi
  rm -rf "$TMP_DIR"
}
trap 'exit 130' INT
trap 'exit 143' TERM
trap cleanup EXIT

wait_for_healthy() {
  local stack_fn="$1"
  local service="$2"
  local timeout="${3:-150}"
  local elapsed=0
  local cid=""
  local status=""

  while [[ "$elapsed" -lt "$timeout" ]]; do
    cid="$("$stack_fn" ps -q "$service" 2>/dev/null || true)"
    if [[ -n "$cid" ]]; then
      status="$(docker inspect --format '{{if .State.Health}}{{.State.Health.Status}}{{else}}{{.State.Status}}{{end}}' "$cid" 2>/dev/null || true)"
      if [[ "$status" == "healthy" ]]; then
        return 0
      fi
      if [[ "$status" == "unhealthy" || "$status" == "exited" || "$status" == "dead" ]]; then
        "$stack_fn" logs --tail=60 "$service" >&2 || true
        fail "Service '$service' entered status '$status'"
      fi
    fi
    sleep 2
    elapsed=$((elapsed + 2))
  done

  "$stack_fn" logs --tail=60 "$service" >&2 || true
  fail "Timed out after ${timeout}s waiting for service '$service' to become healthy (last status: '${status:-none}')"
}

wait_for_caddy_https() {
  local port="$1"
  local timeout="${2:-45}"
  local elapsed=0
  local code=""

  while [[ "$elapsed" -lt "$timeout" ]]; do
    code="$(curl -k -sS -o /dev/null -w '%{http_code}' "https://localhost:${port}/nddbc.html" 2>/dev/null || true)"
    if [[ "$code" == "200" ]]; then
      return 0
    fi
    sleep 1
    elapsed=$((elapsed + 1))
  done

  fail "Timed out after ${timeout}s waiting for Caddy HTTPS on localhost:${port} (last HTTP code: '${code:-none}')"
}

http_status_https() {
  local url="$1"
  curl -k -sS -o /dev/null -w '%{http_code}' "$url"
}

# Pre-flight: verify Docker daemon is reachable
docker info >/dev/null 2>&1 || fail "Docker daemon is not reachable (cannot connect to docker.sock)"

# Prepare isolated secrets and temporary .env files
mkdir -p "$SECRETS_DIR"
SECRETS_DIR="$SECRETS_DIR" bash scripts/init-secrets.sh >/dev/null

cat > "$DEV_ENV" <<EOF
SITE_DOMAIN=localhost
ACME_EMAIL=ops@example.com
HTTP_PORT=${HTTP_PORT}
HTTPS_PORT=${HTTPS_PORT}
PHP_VERSION=8.4
DB_NAME=${E2E_DB_NAME}
DB_USER=${E2E_DB_USER}
DEV_DB_PORT=${DEV_DB_PORT}
DEV_ADMINER_PORT=${DEV_ADMINER_PORT}
ZC_ADMIN_DIR=${ZC_ADMIN_DIR}
XDEBUG_MODE=off
ADMIN_ALLOWED_IPS=
EOF

cat > "$PROD_ENV" <<EOF
SITE_DOMAIN=localhost
ACME_EMAIL=ops@example.com
HTTP_PORT=${HTTP_PORT}
HTTPS_PORT=${HTTPS_PORT}
PHP_VERSION=8.4
DB_NAME=${E2E_DB_NAME}
DB_USER=${E2E_DB_USER}
DEV_DB_PORT=${DEV_DB_PORT}
DEV_ADMINER_PORT=${DEV_ADMINER_PORT}
ZC_ADMIN_DIR=${ZC_ADMIN_DIR}
XDEBUG_MODE=off
ADMIN_ALLOWED_IPS=
EOF

# Derive temporary prod Caddyfile using internal TLS on localhost while preserving all Caddyfile.prod hardening
awk '
{
  if ($0 ~ /^[[:space:]]*email[[:space:]]+\{\$ACME_EMAIL\}[[:space:]]*$/) {
    print "\tlocal_certs"
    next
  }
  print
  if ($0 ~ /^\{\$SITE_DOMAIN\}[[:space:]]*\{[[:space:]]*$/) {
    print "\ttls internal"
  }
}
' infra/caddy/Caddyfile.prod > "$PROD_CADDYFILE"

grep -q 'local_certs' "$PROD_CADDYFILE" || fail "Derived Caddyfile.prod.e2e missing local_certs"
grep -q 'tls internal' "$PROD_CADDYFILE" || fail "Derived Caddyfile.prod.e2e missing tls internal"
grep -q 'X-Content-Type-Options' "$PROD_CADDYFILE" || fail "Derived Caddyfile.prod.e2e missing security headers"

cat > "$PROD_OVERRIDE" <<EOF
services:
  caddy:
    volumes:
      - ${PROD_CADDYFILE}:/etc/caddy/Caddyfile:ro
EOF

# Defensive cleanup of isolated test projects in case a previous run aborted violently
compose_dev down -v --remove-orphans >/dev/null 2>&1 || true
compose_prod down -v --remove-orphans >/dev/null 2>&1 || true

# ==============================================================================
# 1. DEV STACK E2E (runs first, torn down before prod due to shared IPAM subnets)
# ==============================================================================
echo "==> Starting Dev E2E stack (${DEV_PROJECT})..."
compose_dev up -d --build

wait_for_healthy compose_dev mariadb 150
wait_for_healthy compose_dev zencart 150
wait_for_caddy_https "$HTTPS_PORT" 45
pass "Dev stack mariadb and zencart are healthy and Caddy HTTPS responds"

dev_zc_install_code="$(http_status_https "https://localhost:${HTTPS_PORT}/zc_install/index.php")"
[[ "$dev_zc_install_code" == "200" ]] || fail "Expected HTTP 200 for dev /zc_install/index.php, got ${dev_zc_install_code}"
pass "Dev HTTPS route to /zc_install/index.php returns HTTP 200"

# Review Focus #4 (.htaccess enforcement in dev)
dev_includes_code="$(http_status_https "https://localhost:${HTTPS_PORT}/includes/version.php")"
[[ "$dev_includes_code" == "403" ]] || fail "Expected HTTP 403 for dev /includes/version.php, got ${dev_includes_code}"

dev_logs_code="$(http_status_https "https://localhost:${HTTPS_PORT}/logs/")"
[[ "$dev_logs_code" == "403" ]] || fail "Expected HTTP 403 for dev /logs/, got ${dev_logs_code}"

DEV_IMG_PROBE_NAME="_narvin_probe_dev_$$.php"
DEV_IMG_PROBE_PATH="zencart/images/${DEV_IMG_PROBE_NAME}"
TEMP_HOST_FILES+=("$DEV_IMG_PROBE_PATH")
printf '<?php echo "NARVIN_DEV_PROBE_EXECUTED";\n' > "$DEV_IMG_PROBE_PATH"

dev_img_body="$TMP_DIR/dev_img_probe.body"
dev_img_code="$(curl -k -sS -o "$dev_img_body" -w '%{http_code}' "https://localhost:${HTTPS_PORT}/images/${DEV_IMG_PROBE_NAME}")"
rm -f "$DEV_IMG_PROBE_PATH"
[[ "$dev_img_code" == "403" ]] || fail "Expected HTTP 403 for dev /images/${DEV_IMG_PROBE_NAME}, got ${dev_img_code}"
if grep -q "NARVIN_DEV_PROBE_EXECUTED" "$dev_img_body" 2>/dev/null; then
  fail "Dev /images/ executed PHP probe instead of blocking via .htaccess"
fi
pass "Dev .htaccess enforcement denies /includes/version.php (403), /logs/ (403), and PHP in /images/ (403)"

# Verify runtime Apache SetEnvIfExpr trusts X-Forwarded-Proto: https ONLY from 172.28.20.2
DEV_PROTO_PROBE_NAME="_narvin_proto_probe_$$.php"
DEV_PROTO_PROBE_PATH="zencart/${DEV_PROTO_PROBE_NAME}"
TEMP_HOST_FILES+=("$DEV_PROTO_PROBE_PATH")
printf '<?php echo "HTTPS=" . ($_SERVER["HTTPS"] ?? "") . "\n";\n' > "$DEV_PROTO_PROBE_PATH"

caddy_proto_out="$(curl -k -fsS "https://localhost:${HTTPS_PORT}/${DEV_PROTO_PROBE_NAME}")"
spoof_proto_out="$(compose_dev exec -T zencart curl -fsS -H "X-Forwarded-Proto: https" "http://127.0.0.1:8080/${DEV_PROTO_PROBE_NAME}")"
rm -f "$DEV_PROTO_PROBE_PATH"

[[ "$caddy_proto_out" == "HTTPS=on" ]] || fail "Expected HTTPS=on when proxied via Caddy (172.28.20.2), got: '$caddy_proto_out'"
[[ "$spoof_proto_out" == "HTTPS=" ]] || fail "Expected empty HTTPS for spoofed X-Forwarded-Proto from 127.0.0.1, got: '$spoof_proto_out'"
pass "Apache SetEnvIfExpr sets HTTPS=on for Caddy (172.28.20.2) and ignores spoofed X-Forwarded-Proto from non-proxy peer"

# Verify zencart connects to mariadb using both pdo_mysql and mysqli with /run/secrets/db_app_password
compose_dev exec -T zencart php -r '
$host = getenv("DB_HOST") ?: "mariadb";
$name = getenv("DB_NAME") ?: "";
$user = getenv("DB_USER") ?: "";
$pass = trim((string) file_get_contents("/run/secrets/db_app_password"));
if ($pass === "") { fwrite(STDERR, "Empty db_app_password secret\n"); exit(1); }

$pdo = new PDO("mysql:host={$host};dbname={$name};charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
if ((int) $pdo->query("SELECT 1")->fetchColumn() !== 1) {
    fwrite(STDERR, "PDO SELECT 1 failed\n");
    exit(1);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mysqli = new mysqli($host, $user, $pass, $name);
$res = $mysqli->query("SELECT 1");
$row = $res->fetch_row();
if ((int) ($row[0] ?? 0) !== 1) {
    fwrite(STDERR, "mysqli SELECT 1 failed\n");
    exit(1);
}
$mysqli->close();
' || fail "Dev zencart failed to connect to mariadb via pdo_mysql and mysqli"
pass "Dev zencart connects to mariadb via pdo_mysql and mysqli using /run/secrets/db_app_password"

# Verify mailpit UI responds 200 on 127.0.0.1:8025 and is bound strictly to 127.0.0.1
mp_elapsed=0
mp_code=""
while [[ "$mp_elapsed" -lt 20 ]]; do
  mp_code="$(curl -sS -o /dev/null -w '%{http_code}' "http://127.0.0.1:8025/" 2>/dev/null || true)"
  if [[ "$mp_code" == "200" ]]; then
    break
  fi
  sleep 1
  mp_elapsed=$((mp_elapsed + 1))
done
[[ "$mp_code" == "200" ]] || fail "Expected HTTP 200 from Mailpit UI at http://127.0.0.1:8025/, got '${mp_code:-none}'"

mp_cid="$(compose_dev ps -q mailpit)"
[[ -n "$mp_cid" ]] || fail "Could not resolve mailpit container ID"
mp_port_binding="$(docker port "$mp_cid" 8025/tcp)"
echo "$mp_port_binding" | grep -qxE '127\.0\.0\.1:8025' || fail "Expected mailpit 8025/tcp bound strictly to 127.0.0.1:8025, got: $mp_port_binding"
pass "Mailpit UI returns HTTP 200 and 8025/tcp is bound strictly to 127.0.0.1"

# Verify Adminer UI responds 200 on 127.0.0.1:${DEV_ADMINER_PORT} and is bound strictly to 127.0.0.1
adm_elapsed=0
adm_code=""
while [[ "$adm_elapsed" -lt 20 ]]; do
  adm_code="$(curl -sS -o /dev/null -w '%{http_code}' "http://127.0.0.1:${DEV_ADMINER_PORT}/" 2>/dev/null || true)"
  if [[ "$adm_code" == "200" ]]; then
    break
  fi
  sleep 1
  adm_elapsed=$((adm_elapsed + 1))
done
[[ "$adm_code" == "200" ]] || fail "Expected HTTP 200 from Adminer UI at http://127.0.0.1:${DEV_ADMINER_PORT}/, got '${adm_code:-none}'"

adm_cid="$(compose_dev ps -q adminer)"
[[ -n "$adm_cid" ]] || fail "Could not resolve adminer container ID"
adm_port_binding="$(docker port "$adm_cid" 8080/tcp)"
echo "$adm_port_binding" | grep -qxE "127\\.0\\.0\\.1:${DEV_ADMINER_PORT}" || fail "Expected adminer 8080/tcp bound strictly to 127.0.0.1:${DEV_ADMINER_PORT}, got: $adm_port_binding"
pass "Adminer UI returns HTTP 200 and 8080/tcp is bound strictly to 127.0.0.1:${DEV_ADMINER_PORT}"

# Tear down dev stack completely BEFORE starting prod stack (shared IPAM subnets)
echo "==> Tearing down Dev E2E stack before starting Prod E2E stack..."
compose_dev down -v --remove-orphans
pass "Dev E2E stack torn down cleanly"

# ==============================================================================
# 2. PROD STACK E2E
# ==============================================================================
echo "==> Building and starting Prod E2E stack (${PROD_PROJECT})..."
compose_prod up -d --build

wait_for_healthy compose_prod mariadb 150
wait_for_healthy compose_prod zencart 150
wait_for_caddy_https "$HTTPS_PORT" 45
pass "Prod stack mariadb and zencart are healthy and Caddy HTTPS responds"

# Verify non-root user (UID 33) and read-only rootfs
prod_uid="$(compose_prod exec -T zencart id -u)"
prod_uid="${prod_uid//[[:space:]]/}"
[[ "$prod_uid" == "33" ]] || fail "Expected prod zencart UID 33 (www-data), got '$prod_uid'"

if compose_prod exec -T zencart touch /var/www/html/test_ro.php >/dev/null 2>&1; then
  fail "Prod zencart rootfs should be read-only, but touch /var/www/html/test_ro.php succeeded"
fi
pass "Prod zencart runs as non-root UID 33 with read-only rootfs"

# Review Focus #5: /var/www/html/images (and all 7 writable volumes) are writable AND seeded
compose_prod exec -T zencart sh -eu -c '
  touch /var/www/html/images/_narvin_write_check
  rm -f /var/www/html/images/_narvin_write_check
  test -f /var/www/html/images/.htaccess
  for ht_dir in images logs cache media pub download; do
    test -f "/var/www/html/${ht_dir}/.htaccess"
  done
  seed_count="$(find /opt/zencart-seed/images -type f | wc -l | tr -d " ")"
  live_count="$(find /var/www/html/images -type f | wc -l | tr -d " ")"
  if [ "$seed_count" -eq 0 ] || [ "$live_count" -lt "$seed_count" ]; then
    echo "Expected seeded images >= $seed_count, got $live_count" >&2
    exit 1
  fi
' || fail "Prod /var/www/html/images writability or writable volume .htaccess seed verification failed"
pass "Prod writable volumes are writable and retain seeded .htaccess + assets"

# Verify scripts/db-init-prod.sh initializes MariaDB schema with InnoDB + hardened admin/config and refuses second run without --force
E2E_ADMIN_PW_FILE="$TMP_DIR/zc_admin_password.txt"
printf 'NarvinE2eStrongPass!2026\n' > "$E2E_ADMIN_PW_FILE"
chmod 0600 "$E2E_ADMIN_PW_FILE"

PROD_COMPOSE_STR="${COMPOSE_STR} -p ${PROD_PROJECT} --env-file ${PROD_ENV} -f compose.yaml -f compose.prod.yaml -f ${PROD_OVERRIDE}"
ENV_FILE="$PROD_ENV" \
  SECRETS_DIR="$SECRETS_DIR" \
  COMPOSE_CMD="$PROD_COMPOSE_STR" \
  ZC_ADMIN_USER="narvin_e2e_admin" \
  ZC_ADMIN_PASSWORD_FILE="$E2E_ADMIN_PW_FILE" \
  ./scripts/db-init-prod.sh || fail "scripts/db-init-prod.sh failed on initial run against live MariaDB"

prod_table_count="$(
  compose_prod exec -T mariadb sh -c \
    'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb -N -s -u "$1" "$2" -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE();"' \
    _ "$E2E_DB_USER" "$E2E_DB_NAME"
)"
prod_table_count="${prod_table_count//[[:space:]]/}"
[[ "$prod_table_count" =~ ^[0-9]+$ && "$prod_table_count" -gt 0 ]] || fail "Expected >0 Zen Cart tables after db-init-prod.sh, got '${prod_table_count}'"

myisam_count="$(
  compose_prod exec -T mariadb sh -c \
    'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb -N -s -u "$1" "$2" -e "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND (ENGINE = '\''MyISAM'\'' OR (TABLE_TYPE = '\''BASE TABLE'\'' AND ENGINE <> '\''InnoDB'\''));"' \
    _ "$E2E_DB_USER" "$E2E_DB_NAME"
)"
myisam_count="${myisam_count//[[:space:]]/}"
[[ "$myisam_count" == "0" ]] || fail "Expected all tables in '${E2E_DB_NAME}' to use InnoDB (0 MyISAM/non-InnoDB), got '${myisam_count}'"

admin_row="$(
  compose_prod exec -T mariadb sh -c \
    'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb -N -s -u "$1" "$2" -e "SELECT admin_name, admin_email, admin_pass, CAST(pwd_last_change_date AS CHAR), reset_token FROM admin WHERE admin_id = 1;"' \
    _ "$E2E_DB_USER" "$E2E_DB_NAME"
)"
IFS=$'\t' read -r db_admin_name db_admin_email db_admin_pass db_pwd_changed db_reset_token <<<"$admin_row"
[[ "$db_admin_name" == "narvin_e2e_admin" ]] || fail "Expected admin_id=1 admin_name='narvin_e2e_admin', got '${db_admin_name}'"
[[ "$db_admin_email" == "ops@example.com" ]] || fail "Expected admin_id=1 admin_email='ops@example.com', got '${db_admin_email}'"
[[ "$db_admin_pass" != "351683ea4e19efe34874b501fdbf9792:9b" ]] || fail "Default salted MD5 password hash is still active for admin_id=1"
[[ "$db_admin_pass" == \$2y\$* || "$db_admin_pass" == \$2a\$* || "$db_admin_pass" == \$argon2* ]] || fail "Expected bcrypt/Argon2 admin_pass hash, got '${db_admin_pass}'"
[[ "$db_pwd_changed" != "0001-01-01 00:00:00" ]] || fail "Expected pwd_last_change_date updated from 0001-01-01 00:00:00"
[[ -z "$db_reset_token" ]] || fail "Expected empty reset_token, got '${db_reset_token}'"

cfg_rows="$(
  compose_prod exec -T mariadb sh -c \
    'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb -N -s -u "$1" "$2" -e "SELECT configuration_key, configuration_value FROM configuration WHERE configuration_key IN ('\''SESSION_WRITE_DIRECTORY'\'', '\''EMAIL_TRANSPORT'\'', '\''SSLPWSTATUSCHECK'\'', '\''STORE_OWNER_EMAIL_ADDRESS'\'', '\''EMAIL_FROM'\'');"' \
    _ "$E2E_DB_USER" "$E2E_DB_NAME"
)"
printf '%s\n' "$cfg_rows" | grep -qxF $'SESSION_WRITE_DIRECTORY\t/var/www/html/cache' || fail "Unexpected SESSION_WRITE_DIRECTORY in DB: $cfg_rows"
printf '%s\n' "$cfg_rows" | grep -qxF $'EMAIL_TRANSPORT\tsmtpauth' || fail "Unexpected EMAIL_TRANSPORT in DB: $cfg_rows"
printf '%s\n' "$cfg_rows" | grep -qxF $'SSLPWSTATUSCHECK\t1:1' || fail "Unexpected SSLPWSTATUSCHECK in DB: $cfg_rows"
printf '%s\n' "$cfg_rows" | grep -qxF $'STORE_OWNER_EMAIL_ADDRESS\tops@example.com' || fail "Unexpected STORE_OWNER_EMAIL_ADDRESS in DB: $cfg_rows"
printf '%s\n' "$cfg_rows" | grep -qxF $'EMAIL_FROM\tops@example.com' || fail "Unexpected EMAIL_FROM in DB: $cfg_rows"

set +e
ENV_FILE="$PROD_ENV" \
  SECRETS_DIR="$SECRETS_DIR" \
  COMPOSE_CMD="$PROD_COMPOSE_STR" \
  ZC_ADMIN_USER="narvin_e2e_admin" \
  ZC_ADMIN_PASSWORD_FILE="$E2E_ADMIN_PW_FILE" \
  ./scripts/db-init-prod.sh >/dev/null 2>&1
second_init_rc=$?
set -e
[[ "$second_init_rc" -ne 0 ]] || fail "Expected scripts/db-init-prod.sh without --force to abort non-zero on populated DB"
pass "scripts/db-init-prod.sh initialized ${prod_table_count} InnoDB tables, hardened admin + config, and refused unforced re-init"

# Run scripts/db-backup.sh against live prod mariadb and verify 0600 valid gzip dump
E2E_BACKUPS_DIR="$TMP_DIR/backups"
ENV_FILE="$PROD_ENV" \
  SECRETS_DIR="$SECRETS_DIR" \
  BACKUPS_DIR="$E2E_BACKUPS_DIR" \
  COMPOSE_CMD="$PROD_COMPOSE_STR" \
  ./scripts/db-backup.sh || fail "scripts/db-backup.sh failed against live prod mariadb"

shopt -s nullglob
e2e_backups=("$E2E_BACKUPS_DIR"/"${E2E_DB_NAME}"_*.sql.gz)
shopt -u nullglob
[[ "${#e2e_backups[@]}" -eq 1 ]] || fail "Expected 1 backup file in $E2E_BACKUPS_DIR, found ${#e2e_backups[@]}"
e2e_backup_file="${e2e_backups[0]}"
TEMP_HOST_FILES+=("$e2e_backup_file")
[[ -s "$e2e_backup_file" ]] || fail "Backup file is empty: $e2e_backup_file"
[[ "$(file_mode "$e2e_backup_file")" == "600" ]] || fail "Expected 0600 permissions on backup file, got $(file_mode "$e2e_backup_file")"
gzip -t "$e2e_backup_file" || fail "Prod backup file failed gzip -t integrity check"
gzip -dc "$e2e_backup_file" > "$TMP_DIR/prod_backup.sql"
grep -q "CREATE TABLE" "$TMP_DIR/prod_backup.sql" || fail "Prod backup SQL missing CREATE TABLE"
grep -q "ENGINE=InnoDB" "$TMP_DIR/prod_backup.sql" || fail "Prod backup SQL missing ENGINE=InnoDB"
! grep -q "ENGINE=MyISAM" "$TMP_DIR/prod_backup.sql" || fail "Prod backup SQL unexpectedly contains ENGINE=MyISAM"
pass "scripts/db-backup.sh created valid 0600 gzipped InnoDB backup against live prod mariadb"

# Verify .htaccess + Caddy security via HTTPS
zc_install_prod_code="$(http_status_https "https://localhost:${HTTPS_PORT}/zc_install/")"
[[ "$zc_install_prod_code" == "403" ]] \
  || fail "Expected 403 for prod /zc_install/, got ${zc_install_prod_code}"

git_head_code="$(http_status_https "https://localhost:${HTTPS_PORT}/.git/HEAD")"
[[ "$git_head_code" == "403" ]] || fail "Expected 403 for prod /.git/HEAD, got ${git_head_code}"

includes_cfg_code="$(http_status_https "https://localhost:${HTTPS_PORT}/includes/configure.php")"
[[ "$includes_cfg_code" == "403" ]] || fail "Expected 403 for prod /includes/configure.php, got ${includes_cfg_code}"

download_code="$(http_status_https "https://localhost:${HTTPS_PORT}/download/")"
[[ "$download_code" == "403" ]] || fail "Expected 403 for prod /download/, got ${download_code}"

cache_code="$(http_status_https "https://localhost:${HTTPS_PORT}/cache/")"
[[ "$cache_code" == "403" ]] || fail "Expected 403 for prod /cache/, got ${cache_code}"

admin_code="$(http_status_https "https://localhost:${HTTPS_PORT}/admin/")"
[[ "$admin_code" == "404" ]] || fail "Expected 404 for prod /admin/, got ${admin_code}"

renamed_admin_code="$(http_status_https "https://localhost:${HTTPS_PORT}/${ZC_ADMIN_DIR}/")"
[[ "$renamed_admin_code" == "200" || "$renamed_admin_code" == "302" ]] \
  || fail "Expected 200 or 302 for prod /${ZC_ADMIN_DIR}/, got ${renamed_admin_code}"

# Write probe_prod.php inside writable /var/www/html/images and confirm .htaccess blocks execution
compose_prod exec -T zencart sh -eu -c 'printf "<?php echo \"NARVIN_PROD_PROBE_EXECUTED\";\n" > /var/www/html/images/probe_prod.php'
prod_img_body="$TMP_DIR/prod_img_probe.body"
prod_img_code="$(curl -k -sS -o "$prod_img_body" -w '%{http_code}' "https://localhost:${HTTPS_PORT}/images/probe_prod.php")"
compose_prod exec -T zencart rm -f /var/www/html/images/probe_prod.php
[[ "$prod_img_code" == "403" ]] || fail "Expected 403 for prod /images/probe_prod.php, got ${prod_img_code}"
if grep -q "NARVIN_PROD_PROBE_EXECUTED" "$prod_img_body" 2>/dev/null; then
  fail "Prod /images/ executed PHP probe instead of returning 403"
fi
pass "Prod Caddy + .htaccess block /zc_install/ (${zc_install_prod_code}), /.git/HEAD (403), /includes/configure.php (403), /download/ (403), /cache/ (403), /admin/ (404), PHP in /images/ (403), and serve /${ZC_ADMIN_DIR}/ (${renamed_admin_code})"

# Verify storefront HTTP 200 and Caddy security headers
prod_headers_raw="$TMP_DIR/prod_root.headers"
prod_root_body="$TMP_DIR/prod_root.body"
prod_root_code="$(curl -k -sS -D "$prod_headers_raw" -o "$prod_root_body" -w '%{http_code}' "https://localhost:${HTTPS_PORT}/")"
[[ "$prod_root_code" == "200" ]] || fail "Expected HTTP 200 from prod storefront /, got ${prod_root_code}"

tr -d '\r' < "$prod_headers_raw" > "$TMP_DIR/prod_root.headers.clean"
grep -iqE '^x-content-type-options:[[:space:]]*nosniff$' "$TMP_DIR/prod_root.headers.clean" \
  || fail "Missing X-Content-Type-Options: nosniff header"
grep -iqE '^x-frame-options:[[:space:]]*SAMEORIGIN$' "$TMP_DIR/prod_root.headers.clean" \
  || fail "Missing X-Frame-Options: SAMEORIGIN header"
if grep -iq '^x-powered-by:' "$TMP_DIR/prod_root.headers.clean"; then
  fail "Response leaked X-Powered-By header"
fi
if grep -iqE '^server:.*(apache|php|caddy/)' "$TMP_DIR/prod_root.headers.clean"; then
  fail "Response leaked server/version banner in Server header"
fi
pass "Prod storefront returns HTTP 200 with hardened security headers and no X-Powered-By / Server leak"

# Verify mariadb has NO published host ports and NO outbound internet access
db_cid="$(compose_prod ps -q mariadb)"
[[ -n "$db_cid" ]] || fail "Could not resolve prod mariadb container ID"

db_ports_out="$(docker port "$db_cid" || true)"
[[ -z "$db_ports_out" ]] || fail "Expected no published host ports on prod mariadb, got: $db_ports_out"

docker inspect "$db_cid" | python3 -c '
import json, sys

data = json.load(sys.stdin)[0]
ports = data.get("NetworkSettings", {}).get("Ports", {}) or {}
published = {k: v for k, v in ports.items() if v}
assert not published, f"Expected empty host port bindings on mariadb, got {published}"

nets = list((data.get("NetworkSettings", {}).get("Networks", {}) or {}).keys())
assert len(nets) == 1 and "data" in nets[0], f"Expected mariadb attached only to data network, got {nets}"
print(nets[0])
' > "$TMP_DIR/db_network_name" || fail "Prod mariadb port/network isolation inspection failed"

db_net_name="$(cat "$TMP_DIR/db_network_name")"
docker network inspect "$db_net_name" | python3 -c '
import json, sys
net = json.load(sys.stdin)[0]
net_name = net.get("Name")
is_internal = net.get("Internal")
assert is_internal is True, f"Expected network {net_name} Internal=true, got {is_internal}"
' || fail "Prod mariadb network '$db_net_name' is not marked Internal=true"

if compose_prod exec -T mariadb bash -c 'timeout 3 bash -c "</dev/tcp/1.1.1.1/80"' >/dev/null 2>&1; then
  fail "Prod mariadb unexpectedly established outbound TCP connection to 1.1.1.1:80"
fi
if compose_prod exec -T mariadb bash -c 'timeout 3 bash -c "</dev/tcp/8.8.8.8/53"' >/dev/null 2>&1; then
  fail "Prod mariadb unexpectedly established outbound TCP connection to 8.8.8.8:53"
fi
pass "Prod mariadb has zero published host ports and zero outbound internet access"

# Verify zencart trusts X-Forwarded-Proto: https ONLY from 172.28.20.2
compose_prod exec -T zencart php -r '
require_once "/var/www/html/includes/configure.php";
require_once "/var/www/html/includes/classes/traits/Singleton.php";
require_once "/var/www/html/includes/classes/Request.php";

use Zencart\Request\Request;

if (!defined("TRUSTED_PROXIES") || TRUSTED_PROXIES !== ["172.28.20.2"]) {
    fwrite(STDERR, "Unexpected TRUSTED_PROXIES configuration\n");
    exit(1);
}

unset($_SERVER["HTTPS"], $_SERVER["SCRIPT_URI"], $_SERVER["SERVER_PORT"]);

Request::resetOriginalRemoteAddrForTesting();
$_SERVER["REMOTE_ADDR"] = "172.28.20.2";
$_SERVER["HTTP_X_FORWARDED_PROTO"] = "https";
if (Request::isSecure() !== true) {
    fwrite(STDERR, "Expected Request::isSecure() === true for trusted proxy 172.28.20.2\n");
    exit(1);
}

foreach (["198.51.100.50", "127.0.0.1"] as $untrustedPeer) {
    Request::resetOriginalRemoteAddrForTesting();
    $_SERVER["REMOTE_ADDR"] = $untrustedPeer;
    $_SERVER["HTTP_X_FORWARDED_PROTO"] = "https";
    if (Request::isSecure() !== false) {
        fwrite(STDERR, "Expected Request::isSecure() === false for untrusted peer {$untrustedPeer}\n");
        exit(1);
    }
}
' || fail "Prod Request::isSecure() trusted proxy verification failed"

# Confirm Apache runtime SetEnvIfExpr via live HTTP requests:
# define_page_4.php lives in writable zencart_html_includes volume and has not been loaded by OPcache yet.
compose_prod exec -T zencart sh -eu -c '
  apache2ctl -M 2>/dev/null | grep -q "setenvif_module"
  apache2ctl -M 2>/dev/null | grep -q "remoteip_module"
  grep -qxF "RemoteIPInternalProxy 172.28.20.2" /etc/apache2/conf-enabled/security.conf
  grep -qxF "SetEnvIfExpr \"%{CONN_REMOTE_ADDR} == '\''172.28.20.2'\'' && %{HTTP:X-Forwarded-Proto} == '\''https'\''\" HTTPS=on" /etc/apache2/conf-enabled/security.conf
  code="$(curl -sS -o /dev/null -w "%{http_code}" -H "X-Forwarded-Proto: https" http://127.0.0.1:8080/)"
  [ "$code" = "200" ]
  p4="/var/www/html/includes/languages/english/html_includes/responsive_classic/define_page_4.php"
  cp "$p4" /tmp/define_page_4.php.bak
  printf "<?php echo \"NARVIN_PROD_HTTPS=\" . (\$_SERVER[\"HTTPS\"] ?? \"\") . \"|\"; ?>\n" > "$p4"
' || fail "Prod Apache SetEnvIfExpr prep failed"

prod_caddy_p4="$(curl -k -fsS "https://localhost:${HTTPS_PORT}/index.php?main_page=page_4")"
prod_spoof_p4="$(compose_prod exec -T zencart curl -sS -w '\nHTTP_CODE=%{http_code}\n' -H "X-Forwarded-Proto: https" "http://127.0.0.1:8080/index.php?main_page=page_4")"

compose_prod exec -T zencart sh -eu -c '
  mv /tmp/define_page_4.php.bak /var/www/html/includes/languages/english/html_includes/responsive_classic/define_page_4.php
' || true

grep -qF "NARVIN_PROD_HTTPS=on|" <<<"$prod_caddy_p4" \
  || fail "Expected PHP to see HTTPS=on when proxied via prod Caddy (172.28.20.2)"
grep -qxF "HTTP_CODE=200" <<<"$prod_spoof_p4" \
  || fail "Expected HTTP 200 on direct 127.0.0.1:8080 request inside prod zencart"
grep -qF "NARVIN_PROD_HTTPS=|" <<<"$prod_spoof_p4" \
  || fail "Expected PHP to see empty HTTPS= on direct 127.0.0.1:8080 spoofed X-Forwarded-Proto request"
if grep -qF "NARVIN_PROD_HTTPS=on|" <<<"$prod_spoof_p4"; then
  fail "Prod Apache wrongly trusted spoofed X-Forwarded-Proto: https from 127.0.0.1"
fi
pass "Prod zencart trusts X-Forwarded-Proto: https ONLY from 172.28.20.2 (Caddy HTTPS=on; direct 127.0.0.1 HTTPS=)"

# Tear down prod stack explicitly and confirm zero leftover containers/volumes for test projects
compose_prod down -v --remove-orphans
for proj in "$DEV_PROJECT" "$PROD_PROJECT"; do
  leftover_c="$(docker ps -aq --filter "label=com.docker.compose.project=${proj}")"
  [[ -z "$leftover_c" ]] || fail "Leftover containers found for project ${proj}: ${leftover_c}"
  leftover_v="$(docker volume ls -q --filter "label=com.docker.compose.project=${proj}")"
  [[ -z "$leftover_v" ]] || fail "Leftover volumes found for project ${proj}: ${leftover_v}"
done
pass "All test containers and volumes torn down with zero leftovers"

# ==============================================================================
# 3. REPO CLEANLINESS CHECK
# ==============================================================================
zc_branch="$(git -C zencart rev-parse --abbrev-ref HEAD)"
[[ "$zc_branch" == "development" ]] || fail "Expected zencart branch 'development', got '$zc_branch'"
zc_status="$(git -C zencart status --porcelain)"
[[ -z "$zc_status" ]] || fail "Expected clean zencart working tree, got: $zc_status"
pass "zencart/ remains on clean 'development' branch"
