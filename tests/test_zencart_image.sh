#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

PROD_IMAGE="narvin-zencart-test:prod"
DEV_IMAGE="narvin-zencart-test:dev"
TMP_DIR="$(mktemp -d)"

cleanup() {
  rm -rf "$TMP_DIR"
  docker image rm -f "$PROD_IMAGE" "$DEV_IMAGE" >/dev/null 2>&1 || true
}
trap cleanup EXIT

fail() {
  echo "FAIL: $*" >&2
  exit 1
}

pass() {
  echo "PASS: $*"
}

# 1. Verify required files exist
required_files=(
  ".dockerignore"
  "infra/zencart/Dockerfile"
  "infra/zencart/apache/000-default.conf"
  "infra/zencart/apache/security.conf"
  "infra/zencart/php/php.base.ini"
  "infra/zencart/php/php.dev.ini"
  "infra/zencart/php/php.prod.ini"
  "infra/zencart/configure.prod.php"
  "infra/zencart/entrypoint.sh"
)
for f in "${required_files[@]}"; do
  [[ -f "$f" ]] || fail "Missing required file: $f"
done
[[ -x "infra/zencart/entrypoint.sh" ]] || fail "infra/zencart/entrypoint.sh is not executable"

for ignore_entry in \
  "zencart/includes/configure.php" \
  "zencart/includes/local/configure.php" \
  "zencart/admin/includes/configure.php" \
  "zencart/admin/includes/local/configure*.php" \
  "zencart/vendor"; do
  grep -qxF "$ignore_entry" .dockerignore || fail ".dockerignore missing pattern: $ignore_entry"
done
grep -qxF "SetEnvIfExpr \"%{CONN_REMOTE_ADDR} == '172.28.20.2' && %{HTTP:X-Forwarded-Proto} == 'https'\" HTTPS=on" infra/zencart/apache/security.conf \
  || fail "infra/zencart/apache/security.conf missing SetEnvIfExpr peer-verified HTTPS=on"
grep -qE '^\s*RemoteIPInternalProxy\s+172\.28\.20\.2\s*$' infra/zencart/apache/security.conf \
  || fail "infra/zencart/apache/security.conf missing RemoteIPInternalProxy 172.28.20.2"
grep -qE '^\s*AllowOverride\s+AuthConfig\s+Limit\s+Options\s+Indexes\s+FileInfo\s*$' infra/zencart/apache/000-default.conf \
  || fail "infra/zencart/apache/000-default.conf missing AllowOverride AuthConfig Limit Options Indexes FileInfo"
grep -qE '^\s*Options\s+-Indexes(\s|$)' infra/zencart/apache/000-default.conf \
  || fail "infra/zencart/apache/000-default.conf missing Options -Indexes"
pass "All required Zen Cart image and config files exist with expected exclusions and proxy directives"

# 2. Static syntax checks on host
if command -v php >/dev/null 2>&1; then
  php -l infra/zencart/configure.prod.php >/dev/null || fail "php -l failed on infra/zencart/configure.prod.php"
  pass "php -l passed on infra/zencart/configure.prod.php"
fi
bash -n infra/zencart/entrypoint.sh || fail "bash -n failed on infra/zencart/entrypoint.sh"
pass "bash -n passed on infra/zencart/entrypoint.sh"

# 3. Ensure Docker daemon is reachable before running container build tests
docker info >/dev/null 2>&1 || fail "Docker daemon is not reachable (cannot connect to docker.sock)"

# 4. Review Focus #2: invalid ZC_ADMIN_DIR values MUST fail prod build
for bad_admin in "admin" "" "../bad" "bad/dir" "bad dir"; do
  set +e
  build_out="$(docker build \
    -f infra/zencart/Dockerfile \
    --target prod \
    --build-arg "ZC_ADMIN_DIR=${bad_admin}" \
    -t "narvin-zencart-test:bad" \
    . 2>&1)"
  rc=$?
  set -e
  if [[ "$rc" -eq 0 ]]; then
    docker image rm -f "narvin-zencart-test:bad" >/dev/null 2>&1 || true
    fail "Expected prod build to FAIL for invalid ZC_ADMIN_DIR='${bad_admin}', but it succeeded"
  fi
  echo "$build_out" | grep -q "ERROR: ZC_ADMIN_DIR" || fail "Expected ZC_ADMIN_DIR validation error for '${bad_admin}', got: $build_out"
done
pass "Prod build rejects invalid ZC_ADMIN_DIR values (admin, empty, traversal, spaces/slashes)"

# 4. Build prod image with valid ZC_ADMIN_DIR
docker build \
  -f infra/zencart/Dockerfile \
  --target prod \
  --build-arg "ZC_ADMIN_DIR=narvin_ctrl_9x" \
  -t "$PROD_IMAGE" \
  . || fail "Prod image build failed"
pass "Prod image built successfully with ZC_ADMIN_DIR=narvin_ctrl_9x"

# 5. Inspect prod image internals
uid="$(docker run --rm --entrypoint "" "$PROD_IMAGE" id -u)"
[[ "$uid" != "0" && "$uid" == "33" ]] || fail "Expected non-root www-data UID 33 in prod image, got '$uid'"
pass "Prod container runs as non-root www-data (UID 33)"

mods="$(docker run --rm --entrypoint "" "$PROD_IMAGE" php -m)"
for ext in mysqli pdo_mysql zip intl mbstring fileinfo gd zlib openssl curl xml json "Zend OPcache"; do
  echo "$mods" | grep -Fxq "$ext" || fail "Missing PHP module '$ext' in prod image"
done
pass "All required PHP extensions are enabled in prod image"

docker run --rm --entrypoint "" "$PROD_IMAGE" sh -eu -c '
  for forbidden in \
    /var/www/html/zc_install \
    /var/www/html/.git \
    /var/www/html/admin \
    /var/www/html/not_for_release \
    /var/www/html/composer.json \
    /var/www/html/composer.lock \
    /var/www/html/vendor \
    /var/www/html/narvin_ctrl_9x/includes/configure.php \
    /var/www/html/narvin_ctrl_9x/includes/local/configure.php
  do
    if [ -e "$forbidden" ]; then
      echo "Forbidden path exists: $forbidden" >&2
      exit 1
    fi
  done
  test -f /var/www/html/narvin_ctrl_9x/index.php
  mode="$(stat -c %a /var/www/html/includes/configure.php)"
  test "$mode" = "444"
  test -d /opt/zencart-seed/images
  test -n "$(ls -A /opt/zencart-seed/images)"
  test -d /opt/zencart-seed/html_includes
  test -n "$(ls -A /opt/zencart-seed/html_includes)"
' || fail "Prod image filesystem hardening checks failed"
pass "Prod image excludes forbidden paths, renames admin, locks configure.php (0444), and populates seed dirs"

docker run --rm --entrypoint "" "$PROD_IMAGE" sh -eu -c '
  apache2ctl -t >/dev/null
  mods="$(apache2ctl -M 2>/dev/null)"
  echo "$mods" | grep -q "remoteip_module"
  echo "$mods" | grep -q "setenvif_module"
  echo "$mods" | grep -q "autoindex_module"
  echo "$mods" | grep -q "authz_groupfile_module"
  if echo "$mods" | grep -q "status_module"; then
    echo "status_module must be disabled" >&2
    exit 1
  fi
  grep -qF "SetEnvIfExpr \"%{CONN_REMOTE_ADDR} == '\''172.28.20.2'\'' && %{HTTP:X-Forwarded-Proto} == '\''https'\''\" HTTPS=on" /etc/apache2/conf-enabled/security.conf
  grep -qF "AllowOverride AuthConfig Limit Options Indexes FileInfo" /etc/apache2/sites-enabled/000-default.conf
  grep -qF "Options -Indexes" /etc/apache2/sites-enabled/000-default.conf
' || fail "Prod Apache config test or proxy module checks failed"
pass "Prod Apache config syntax and remoteip/setenvif proxy directives verified"

is_secure_out="$(docker run --rm --entrypoint "" "$PROD_IMAGE" php -r '
  require "/var/www/html/includes/classes/traits/Singleton.php";
  require "/var/www/html/includes/classes/Request.php";
  $_SERVER["REMOTE_ADDR"] = "203.0.113.50";
  $_SERVER["HTTPS"] = "on";
  echo \Zencart\Request\Request::isSecure() ? "SECURE_OK" : "SECURE_FAIL";
')"
[[ "$is_secure_out" == "SECURE_OK" ]] || fail "Expected Request::isSecure() to return true when HTTPS=on, got: $is_secure_out"
pass "Zen Cart Request::isSecure() returns true when Apache propagates HTTPS=on"

php_ini_check="$(docker run --rm --entrypoint "" "$PROD_IMAGE" php -r '
  echo "disable_functions=" . ini_get("disable_functions") . "\n";
  echo "display_errors=" . ini_get("display_errors") . "\n";
  echo "expose_php=" . ini_get("expose_php") . "\n";
')"
echo "$php_ini_check" | grep -q 'disable_functions=.*exec' || fail "disable_functions missing exec"
echo "$php_ini_check" | grep -q 'disable_functions=.*shell_exec' || fail "disable_functions missing shell_exec"
echo "$php_ini_check" | grep -Eq 'display_errors=(0|Off)?$' || fail "display_errors must be off/0/empty in prod"
echo "$php_ini_check" | grep -Eq 'expose_php=(0|Off)?$' || fail "expose_php must be off/0/empty in prod"
pass "Prod PHP INI hardening verified (disable_functions, display_errors, expose_php)"

# 6. Verify prod entrypoint fails fast without /run/secrets/db_app_password
set +e
docker run --rm "$PROD_IMAGE" true >/dev/null 2>&1
no_secret_rc=$?
set -e
[[ "$no_secret_rc" -ne 0 ]] || fail "Prod entrypoint should fail fast when /run/secrets/db_app_password is missing"
pass "Prod entrypoint fails fast when db_app_password secret is missing"

# 7. Verify configure.prod.php reads secret and env vars cleanly
printf 's3cr3t_pw_test\n' > "$TMP_DIR/db_app_password"
chmod 0444 "$TMP_DIR/db_app_password"
cfg_check="$(docker run --rm --entrypoint "" \
  -v "$TMP_DIR/db_app_password:/run/secrets/db_app_password:ro" \
  -e SITE_DOMAIN="shop.example.com" \
  -e DB_HOST="mariadb" \
  -e DB_USER="zencart_app" \
  -e DB_NAME="zencart_prod" \
  "$PROD_IMAGE" \
  php -r '
    require "/var/www/html/includes/configure.php";
    echo HTTP_SERVER . "|" . DB_SERVER . "|" . DB_SERVER_USERNAME . "|" . DB_SERVER_PASSWORD . "|" . DB_DATABASE . "|" . SQL_CACHE_METHOD . "|" . SESSION_STORAGE . "|" . implode(",", TRUSTED_PROXIES);
  ')"
[[ "$cfg_check" == "https://shop.example.com|mariadb|zencart_app|s3cr3t_pw_test|zencart_prod|database|database|172.28.20.2" ]] || fail "Unexpected configure.prod.php values: $cfg_check"
pass "configure.prod.php defines expected constants from env and secret"

# 8. Verify entrypoint seeds empty mounted directories without writing outside them
mkdir -p "$TMP_DIR/mnt_images" "$TMP_DIR/mnt_html"
chmod 0777 "$TMP_DIR/mnt_images" "$TMP_DIR/mnt_html"
docker run --rm --read-only \
  --tmpfs /var/run/apache2:uid=33,gid=33 \
  --tmpfs /var/lock/apache2:uid=33,gid=33 \
  --tmpfs /tmp:uid=33,gid=33 \
  -v "$TMP_DIR/db_app_password:/run/secrets/db_app_password:ro" \
  -v "$TMP_DIR/mnt_images:/var/www/html/images" \
  -v "$TMP_DIR/mnt_html:/var/www/html/includes/languages/english/html_includes" \
  "$PROD_IMAGE" \
  sh -c 'test -n "$(ls -A /var/www/html/images)" && test -n "$(ls -A /var/www/html/includes/languages/english/html_includes)"' \
  || fail "Entrypoint failed to seed empty mounted volumes under read_only"
pass "Entrypoint seeds empty images and html_includes volumes under read_only"

# 9. Build dev image and verify composer + non-root user
docker build \
  -f infra/zencart/Dockerfile \
  --target dev \
  -t "$DEV_IMAGE" \
  . || fail "Dev image build failed"

dev_uid="$(docker run --rm --entrypoint "" "$DEV_IMAGE" id -u)"
[[ "$dev_uid" == "33" ]] || fail "Expected non-root UID 33 in dev image, got '$dev_uid'"
docker run --rm --entrypoint "" "$DEV_IMAGE" composer --version >/dev/null || fail "composer --version failed in dev image"
pass "Dev image built successfully as UID 33 with composer working"

echo "ALL ZENCART IMAGE TESTS PASSED"
