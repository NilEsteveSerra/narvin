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

DEV_CADDYFILE="infra/caddy/Caddyfile.dev"
PROD_CADDYFILE="infra/caddy/Caddyfile.prod"
SERVICES_DIR="infra/caddy/services.d"

# 1. Verify required Caddy files exist
for f in "$DEV_CADDYFILE" "$PROD_CADDYFILE" "$SERVICES_DIR/.gitkeep" "$SERVICES_DIR/README.md"; do
  [[ -f "$f" ]] || fail "Missing required file: $f"
done
pass "All required Caddy configuration and services.d files exist"

# 2. Verify Caddyfile.dev directives (POSIX ERE [[:space:]])
grep -qE '^[[:space:]]*local_certs[[:space:]]*$' "$DEV_CADDYFILE" || fail "$DEV_CADDYFILE missing local_certs"
grep -qE '^\{[[:space:]]*\$SITE_DOMAIN:localhost[[:space:]]*\}[[:space:]]*\{' "$DEV_CADDYFILE" || fail "$DEV_CADDYFILE missing {\$SITE_DOMAIN:localhost} site block"
grep -qE '^[[:space:]]*tls[[:space:]]+internal[[:space:]]*$' "$DEV_CADDYFILE" || fail "$DEV_CADDYFILE missing tls internal"
grep -qE '^[[:space:]]*encode[[:space:]]+zstd[[:space:]]+gzip[[:space:]]*$' "$DEV_CADDYFILE" || fail "$DEV_CADDYFILE missing encode zstd gzip"
grep -qE '^[[:space:]]*import[[:space:]]+/etc/caddy/services\.d/\*\.caddy[[:space:]]*$' "$DEV_CADDYFILE" || fail "$DEV_CADDYFILE missing import /etc/caddy/services.d/*.caddy"
grep -qE '^[[:space:]]*reverse_proxy[[:space:]]+zencart:8080[[:space:]]*$' "$DEV_CADDYFILE" || fail "$DEV_CADDYFILE missing reverse_proxy zencart:8080"
pass "Caddyfile.dev contains expected development directives"

# 3. Verify Caddyfile.prod hardening directives & comments
grep -qE '^[[:space:]]*email[[:space:]]+\{\$ACME_EMAIL\}[[:space:]]*$' "$PROD_CADDYFILE" || fail "$PROD_CADDYFILE missing email {\$ACME_EMAIL}"
grep -qE '^\{[[:space:]]*\$SITE_DOMAIN[[:space:]]*\}[[:space:]]*\{' "$PROD_CADDYFILE" || fail "$PROD_CADDYFILE missing {\$SITE_DOMAIN} site block"
grep -qE '^[[:space:]]*max_size[[:space:]]+25MB[[:space:]]*$' "$PROD_CADDYFILE" || fail "$PROD_CADDYFILE missing request_body max_size 25MB"

for header_directive in \
  "Strict-Transport-Security" \
  "X-Content-Type-Options" \
  "X-Frame-Options" \
  "Referrer-Policy" \
  "Permissions-Policy" \
  "-Server" \
  "-X-Powered-By"; do
  grep -qE "^[[:space:]]*${header_directive}([[:space:]]|$)" "$PROD_CADDYFILE" \
    || fail "$PROD_CADDYFILE missing security header directive: $header_directive"
done

grep -qE '^[[:space:]]*path[[:space:]]+.*(/zc_install\*).*\*\.sql.*\*\.bak.*\*\.log' "$PROD_CADDYFILE" \
  || fail "$PROD_CADDYFILE missing @blocked path rules for /zc_install*, *.sql, *.bak, *.log"

grep -qE '^[[:space:]]*path[[:space:]]+/\.\*' "$PROD_CADDYFILE" || fail "$PROD_CADDYFILE missing @dotfiles path /.* rule"
grep -qE '^[[:space:]]*not[[:space:]]+path[[:space:]]+/\.well-known/acme-challenge/\*[[:space:]]*$' "$PROD_CADDYFILE" \
  || fail "$PROD_CADDYFILE missing ACME HTTP-01 exclusion (not path /.well-known/acme-challenge/*)"

# Ensure trusted_proxies is NOT actively enabled (must only appear in comments, if at all)
if grep -vE '^[[:space:]]*#' "$PROD_CADDYFILE" | grep -q 'trusted_proxies'; then
  fail "$PROD_CADDYFILE must NOT enable trusted_proxies actively (direct internet edge default)"
fi
grep -qE '^[[:space:]]*#.*trusted_proxies' "$PROD_CADDYFILE" \
  || fail "$PROD_CADDYFILE should document commented optional trusted_proxies snippet for Cloudflare/CDN"

# Ensure optional admin IP allowlist is commented out so empty ADMIN_ALLOWED_IPS passes caddy validate
if grep -vE '^[[:space:]]*#' "$PROD_CADDYFILE" | grep -q 'ADMIN_ALLOWED_IPS'; then
  fail "$PROD_CADDYFILE must keep ADMIN_ALLOWED_IPS allowlist commented out by default"
fi
grep -qE '^[[:space:]]*#.*ZC_ADMIN_DIR' "$PROD_CADDYFILE" \
  || fail "$PROD_CADDYFILE should include commented optional /{\$ZC_ADMIN_DIR}/* IP allowlist hook"

grep -qE '^[[:space:]]*handle[[:space:]]+@blocked[[:space:]]*\{[[:space:]]*$' "$PROD_CADDYFILE" \
  || fail "$PROD_CADDYFILE missing handle @blocked block"
grep -qE '^[[:space:]]*handle[[:space:]]+@dotfiles[[:space:]]*\{[[:space:]]*$' "$PROD_CADDYFILE" \
  || fail "$PROD_CADDYFILE missing handle @dotfiles block"
grep -qE '^[[:space:]]*respond[[:space:]]+403[[:space:]]*$' "$PROD_CADDYFILE" \
  || fail "$PROD_CADDYFILE missing respond 403 inside handle block"
grep -qE '^[[:space:]]*import[[:space:]]+/etc/caddy/services\.d/\*\.caddy[[:space:]]*$' "$PROD_CADDYFILE" || fail "$PROD_CADDYFILE missing import /etc/caddy/services.d/*.caddy"
grep -qE '^[[:space:]]*handle[[:space:]]*\{[[:space:]]*$' "$PROD_CADDYFILE" || fail "$PROD_CADDYFILE should wrap fallback reverse_proxy in handle { ... }"
grep -qE '^[[:space:]]*reverse_proxy[[:space:]]+zencart:8080[[:space:]]*$' "$PROD_CADDYFILE" || fail "$PROD_CADDYFILE missing reverse_proxy zencart:8080"
pass "Caddyfile.prod passes all static hardening checks"

# 4. Verify services.d/README.md documents drop-in usage
grep -q 'services.d' "$SERVICES_DIR/README.md" || fail "$SERVICES_DIR/README.md missing services.d documentation"
grep -q 'reverse_proxy' "$SERVICES_DIR/README.md" || fail "$SERVICES_DIR/README.md missing reverse_proxy example"
pass "services.d/README.md documents route snippet extension pattern"

# 5. Docker-based Caddy validation & adapted JSON inspection (Review Focus #3)
docker info >/dev/null 2>&1 || fail "Docker daemon is not reachable (cannot connect to docker.sock)"

docker run --rm \
  -e SITE_DOMAIN=localhost \
  -v "$PWD/$DEV_CADDYFILE:/etc/caddy/Caddyfile:ro" \
  -v "$PWD/$SERVICES_DIR:/etc/caddy/services.d:ro" \
  caddy:2-alpine \
  caddy validate --config /etc/caddy/Caddyfile \
  || fail "caddy validate failed for $DEV_CADDYFILE"
pass "caddy validate passed for Caddyfile.dev"

docker run --rm \
  -e SITE_DOMAIN=shop.example.com \
  -e ACME_EMAIL=ops@example.com \
  -e ZC_ADMIN_DIR=narvin_ctrl_9x \
  -v "$PWD/$PROD_CADDYFILE:/etc/caddy/Caddyfile:ro" \
  -v "$PWD/$SERVICES_DIR:/etc/caddy/services.d:ro" \
  caddy:2-alpine \
  caddy validate --config /etc/caddy/Caddyfile \
  || fail "caddy validate failed for $PROD_CADDYFILE"
pass "caddy validate passed for Caddyfile.prod"

adapted_json="$(
  docker run --rm \
    -e SITE_DOMAIN=shop.example.com \
    -e ACME_EMAIL=ops@example.com \
    -e ZC_ADMIN_DIR=narvin_ctrl_9x \
    -v "$PWD/$PROD_CADDYFILE:/etc/caddy/Caddyfile:ro" \
    -v "$PWD/$SERVICES_DIR:/etc/caddy/services.d:ro" \
    caddy:2-alpine \
    caddy adapt --config /etc/caddy/Caddyfile --adapter caddyfile
)" || fail "caddy adapt failed for $PROD_CADDYFILE"

command -v python3 >/dev/null 2>&1 || fail "python3 is required to inspect adapted Caddy JSON"

python3 -c '
import json, sys

cfg = json.loads(sys.stdin.read())
servers = cfg.get("apps", {}).get("http", {}).get("servers", {})
assert servers, "No HTTP servers found in adapted Caddy JSON"

def find_trusted_proxies(obj):
    if isinstance(obj, dict):
        if "trusted_proxies" in obj:
            return True
        return any(find_trusted_proxies(v) for v in obj.values())
    if isinstance(obj, list):
        return any(find_trusted_proxies(v) for v in obj)
    return False

assert not find_trusted_proxies(servers), "trusted_proxies must not be active in adapted Caddyfile.prod JSON"

def iter_routes(routes):
    for r in routes or []:
        yield r
        for h in r.get("handle", []):
            if h.get("handler") == "subroute":
                yield from iter_routes(h.get("routes", []))

def has_direct_403(route):
    return any(
        h.get("handler") == "static_response" and str(h.get("status_code")) == "403"
        for h in route.get("handle", [])
    )

def is_403(route):
    if has_direct_403(route):
        return True
    for h in route.get("handle", []):
        if h.get("handler") == "subroute":
            for child in h.get("routes", []):
                if not child.get("match") and is_403(child):
                    return True
    return False

first_blocked_403_idx = None
first_dotfile_403_idx = None
first_reverse_proxy_idx = None

for srv in servers.values():
    for idx, route in enumerate(iter_routes(srv.get("routes", []))):
        handles = route.get("handle", [])
        if first_reverse_proxy_idx is None and any(h.get("handler") == "reverse_proxy" for h in handles):
            first_reverse_proxy_idx = idx
        if not is_403(route):
            continue
        for m in route.get("match", []):
            paths = m.get("path", [])
            nots = m.get("not", [])
            if "/zc_install*" in paths and first_blocked_403_idx is None:
                first_blocked_403_idx = idx
            has_dotfile_path = "/.*" in paths
            has_acme_exclusion = any(
                "/.well-known/acme-challenge/*" in n.get("path", [])
                for n in nots
            )
            if has_dotfile_path and has_acme_exclusion and first_dotfile_403_idx is None:
                first_dotfile_403_idx = idx

assert first_blocked_403_idx is not None, (
    "Adapted JSON missing 403 @blocked matcher with path /zc_install*"
)
assert first_dotfile_403_idx is not None, (
    "Adapted JSON missing 403 dotfile matcher with path /.* and not path /.well-known/acme-challenge/*"
)
assert first_reverse_proxy_idx is not None, (
    "Adapted JSON missing reverse_proxy handler"
)
assert first_blocked_403_idx < first_reverse_proxy_idx, (
    f"@blocked 403 route (idx={first_blocked_403_idx}) must appear before reverse_proxy (idx={first_reverse_proxy_idx})"
)
assert first_dotfile_403_idx < first_reverse_proxy_idx, (
    f"@dotfiles 403 route (idx={first_dotfile_403_idx}) must appear before reverse_proxy (idx={first_reverse_proxy_idx})"
)
' <<<"$adapted_json" || fail "Adapted Caddyfile.prod JSON failed Review Focus #3 verification"
pass "Adapted Caddyfile.prod JSON blocks @blocked & dotfiles (403) before reverse_proxy, excludes /.well-known/acme-challenge/*, and omits trusted_proxies"
