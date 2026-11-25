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

# 1. zencart/ branch and clean tree
zc_branch="$(git -C zencart rev-parse --abbrev-ref HEAD)"
[[ "$zc_branch" == "development" ]] || fail "Expected zencart branch 'development', got '$zc_branch'"
zc_status="$(git -C zencart status --porcelain)"
[[ -z "$zc_status" ]] || fail "Expected clean zencart working tree, got: $zc_status"
pass "zencart/ is on clean 'development' branch"

# 2. .gitignore entries
[[ -f .gitignore ]] || fail "Missing .gitignore"
for pattern in "zencart/" ".env" "secrets/*.txt" "secrets/*.pem" "backups/" ".superpowers/"; do
  grep -qxF "$pattern" .gitignore || fail ".gitignore missing pattern: $pattern"
done
pass ".gitignore contains required ignore patterns"

# 3. .env.example variables
[[ -f .env.example ]] || fail "Missing .env.example"
for var in \
  SITE_DOMAIN \
  ACME_EMAIL \
  PHP_VERSION \
  DB_NAME \
  DB_USER \
  DEV_DB_PORT \
  HTTP_PORT \
  HTTPS_PORT \
  ZC_ADMIN_DIR \
  XDEBUG_MODE \
  ADMIN_ALLOWED_IPS; do
  grep -qE "^${var}=" .env.example || fail ".env.example missing ${var}="
done
grep -qE "^HTTP_PORT=80$" .env.example || fail ".env.example should default HTTP_PORT=80"
grep -qE "^HTTPS_PORT=443$" .env.example || fail ".env.example should default HTTPS_PORT=443"
pass ".env.example defines all required variables"

# 4. secrets scaffolding files
[[ -f secrets/.gitkeep ]] || fail "Missing secrets/.gitkeep"
[[ -f secrets/README.md ]] || fail "Missing secrets/README.md"
pass "secrets/.gitkeep and secrets/README.md exist"

# 5. scripts/init-secrets.sh behavior in isolated temp dir
[[ -x scripts/init-secrets.sh ]] || fail "scripts/init-secrets.sh missing or not executable"

TMP_SECRETS="$(mktemp -d)"
trap 'rm -rf "$TMP_SECRETS"' EXIT

SECRETS_DIR="$TMP_SECRETS" bash scripts/init-secrets.sh

for fname in db_root_password.txt db_app_password.txt; do
  fpath="$TMP_SECRETS/$fname"
  [[ -f "$fpath" ]] || fail "init-secrets.sh did not create $fname"
  mode="$(file_mode "$fpath")"
  [[ "$mode" == "600" ]] || fail "Expected mode 600 for $fname, got $mode"
  content="$(cat "$fpath")"
  [[ "${#content}" -ge 32 ]] || fail "Secret $fname shorter than 32 chars (${#content})"
  # Ensure no trailing newline
  if [[ "$(wc -l < "$fpath")" -ne 0 ]]; then
    fail "Secret $fname must not contain a trailing newline"
  fi
done

orig_root="$(cat "$TMP_SECRETS/db_root_password.txt")"
orig_app="$(cat "$TMP_SECRETS/db_app_password.txt")"
[[ "$orig_root" != "$orig_app" ]] || fail "db_root_password and db_app_password must differ"

# Second run without --force must preserve existing secrets
SECRETS_DIR="$TMP_SECRETS" bash scripts/init-secrets.sh
[[ "$(cat "$TMP_SECRETS/db_root_password.txt")" == "$orig_root" ]] || fail "init-secrets.sh overwrote db_root_password.txt without --force"
[[ "$(cat "$TMP_SECRETS/db_app_password.txt")" == "$orig_app" ]] || fail "init-secrets.sh overwrote db_app_password.txt without --force"

# Run with --force must rotate secrets
SECRETS_DIR="$TMP_SECRETS" bash scripts/init-secrets.sh --force
new_root="$(cat "$TMP_SECRETS/db_root_password.txt")"
new_app="$(cat "$TMP_SECRETS/db_app_password.txt")"
[[ "$new_root" != "$orig_root" ]] || fail "--force did not rotate db_root_password.txt"
[[ "$new_app" != "$orig_app" ]] || fail "--force did not rotate db_app_password.txt"
[[ "$(file_mode "$TMP_SECRETS/db_root_password.txt")" == "600" ]] || fail "Mode changed after --force"
[[ "$(file_mode "$TMP_SECRETS/db_app_password.txt")" == "600" ]] || fail "Mode changed after --force"
pass "scripts/init-secrets.sh creates, preserves, and rotates 0600 secrets cleanly"

# 6. services/README.md documents include: and manticore on data/app networks
[[ -f services/README.md ]] || fail "Missing services/README.md"
grep -q "include:" services/README.md || fail "services/README.md must document compose include:"
grep -qi "manticore" services/README.md || fail "services/README.md must include manticore example"
grep -qw "data" services/README.md || fail "services/README.md must document 'data' network attachment"
grep -qw "app" services/README.md || fail "services/README.md must document 'app' network attachment"
pass "services/README.md documents include: pattern with manticore on data and app"

echo "ALL TESTS PASSED"
