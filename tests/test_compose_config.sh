#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

TMP_DIR="$(mktemp -d)"
cleanup() {
  rm -rf "$TMP_DIR"
}
trap cleanup EXIT

fail() {
  echo "FAIL: $*" >&2
  exit 1
}

pass() {
  echo "PASS: $*"
}

# 1. Verify required Compose files and Makefile exist
for f in compose.yaml compose.dev.yaml compose.prod.yaml Makefile; do
  [[ -f "$f" ]] || fail "Missing required file: $f"
done
pass "All required Compose files and Makefile exist"

# 2. Verify make -n targets succeed without requiring .env or secrets on disk
for target in init dev-up dev-down prod-build prod-up prod-down logs logs-dev logs-prod db-init-prod db-backup validate test; do
  make -n "$target" >/dev/null || fail "make -n $target failed"
done

validate_dry_run="$(make -n validate)"
if [[ "$validate_dry_run" != *"docker compose"* && "$validate_dry_run" != *"docker-compose"* ]]; then
  fail "make -n validate did not reference detected Compose binary: $validate_dry_run"
fi
echo "$validate_dry_run" | grep -q "compose.dev.yaml" || fail "make -n validate missing compose.dev.yaml"
echo "$validate_dry_run" | grep -q "compose.prod.yaml" || fail "make -n validate missing compose.prod.yaml"
make -n logs-dev | grep -q "compose.dev.yaml" || fail "make -n logs-dev missing compose.dev.yaml"
make -n logs-prod | grep -q "compose.prod.yaml" || fail "make -n logs-prod missing compose.prod.yaml"
grep -qF 'docker-compose version' Makefile && grep -qF 'version 2\.' Makefile || fail "Makefile must verify standalone docker-compose is v2"
pass "make -n validate and all Makefile targets succeed cleanly"

# 3. Detect Compose CLI (docker compose plugin vs standalone docker-compose v2)
COMPOSE_ARR=()
if docker compose version >/dev/null 2>&1; then
  COMPOSE_ARR=(docker compose)
elif command -v docker-compose >/dev/null 2>&1 && docker-compose version 2>/dev/null | grep -qE '(v2\.|version 2\.)'; then
  COMPOSE_ARR=(docker-compose)
else
  fail "Neither 'docker compose' nor standalone 'docker-compose' v2 is available"
fi

# 4. Create isolated temp .env and temp secret files (never mutate repo state)
mkdir -p "$TMP_DIR/secrets"
printf 'test_root_password_123\n' > "$TMP_DIR/secrets/db_root_password.txt"
printf 'test_app_password_123\n' > "$TMP_DIR/secrets/db_app_password.txt"
chmod 0600 "$TMP_DIR/secrets/db_root_password.txt" "$TMP_DIR/secrets/db_app_password.txt"

cat > "$TMP_DIR/.env" <<'EOF'
SITE_DOMAIN=shop.example.com
ACME_EMAIL=ops@example.com
HTTP_PORT=18080
HTTPS_PORT=18443
PHP_VERSION=8.4
DB_NAME=zencart
DB_USER=zencart_app
DEV_DB_PORT=13306
DEV_ADMINER_PORT=18081
ZC_ADMIN_DIR=narvin_ctrl_9x
XDEBUG_MODE=debug,develop
ADMIN_ALLOWED_IPS=203.0.113.10/32
EOF

# 5. Validate and inspect rendered DEV config
dev_json="$(
  SECRETS_DIR="$TMP_DIR/secrets" \
    "${COMPOSE_ARR[@]}" \
    --env-file "$TMP_DIR/.env" \
    -f compose.yaml \
    -f compose.dev.yaml \
    config --format json
)" || fail "Compose dev config validation failed"

python3 -c '
import json, sys

cfg = json.loads(sys.stdin.read())
services = cfg.get("services", {})
expected = {"caddy", "zencart", "mariadb", "mailpit", "adminer"}
assert set(services.keys()) == expected, f"Expected dev services {expected}, got {set(services.keys())}"

zencart = services["zencart"]
zc_build = zencart.get("build", {})
assert zc_build.get("target") == "dev", f"Expected zencart dev target, got {zc_build}"
zc_env = zencart.get("environment", {})
assert zc_env.get("XDEBUG_MODE") == "debug,develop", f"Expected XDEBUG_MODE=debug,develop, got {zc_env}"
assert zc_env.get("DB_HOST") == "mariadb"

zc_mounts = {v.get("target"): v for v in zencart.get("volumes", []) if isinstance(v, dict)}
assert "/var/www/html" in zc_mounts, f"Dev zencart missing /var/www/html bind mount: {zc_mounts}"

caddy = services["caddy"]
caddy_env = caddy.get("environment", {})
assert caddy_env.get("ADMIN_ALLOWED_IPS") == "203.0.113.10/32", (
    f"Expected ADMIN_ALLOWED_IPS forwarded to dev caddy, got {caddy_env}"
)
caddy_mounts = {v.get("target"): v for v in caddy.get("volumes", []) if isinstance(v, dict)}
assert "/etc/caddy/Caddyfile" in caddy_mounts
assert "Caddyfile.dev" in caddy_mounts["/etc/caddy/Caddyfile"].get("source", "")

mariadb = services["mariadb"]
db_ports = mariadb.get("ports", [])
assert not db_ports, f"MariaDB must stay internal with zero published ports even in dev, got {db_ports}"

mailpit = services["mailpit"]
mp_ports = mailpit.get("ports", [])
assert any(str(p.get("published")) == "8025" and p.get("host_ip") == "127.0.0.1" for p in mp_ports), (
    f"Expected mailpit bound to 127.0.0.1:8025 in dev, got {mp_ports}"
)
assert "app" in mailpit.get("networks", {})

adminer = services["adminer"]
adm_ports = adminer.get("ports", [])
adm_nets = adminer.get("networks", {})
assert any(str(p.get("published")) == "18081" and p.get("host_ip") == "127.0.0.1" for p in adm_ports), (
    f"Expected adminer bound to 127.0.0.1:18081 in dev, got {adm_ports}"
)
assert set(adm_nets.keys()) == {"app", "data"}, (
    f"Expected adminer attached to app and data, got {adm_nets}"
)
assert adminer.get("read_only") is True
assert "ALL" in adminer.get("cap_drop", [])
assert "no-new-privileges:true" in adminer.get("security_opt", [])
assert adminer.get("environment", {}).get("ADMINER_DEFAULT_SERVER") == "mariadb"
' <<<"$dev_json" || fail "Rendered dev Compose assertions failed"
pass "Rendered dev config validates cleanly and includes caddy, zencart, mariadb, mailpit, adminer"

# 6. Validate and inspect rendered PROD config
prod_json="$(
  SECRETS_DIR="$TMP_DIR/secrets" \
    "${COMPOSE_ARR[@]}" \
    --env-file "$TMP_DIR/.env" \
    -f compose.yaml \
    -f compose.prod.yaml \
    config --format json
)" || fail "Compose prod config validation failed"

python3 -c '
import json, sys

cfg = json.loads(sys.stdin.read())
services = cfg.get("services", {})
expected = {"caddy", "zencart", "mariadb"}
assert set(services.keys()) == expected, f"Expected ONLY prod services {expected}, got {set(services.keys())}"
assert "mailpit" not in services

networks = cfg.get("networks", {})
for net_name, subnet in [("edge", "172.28.10.0/24"), ("app", "172.28.20.0/24"), ("data", "172.28.30.0/24")]:
    net = networks.get(net_name, {})
    ipam_cfg = net.get("ipam", {}).get("config", [])
    subnets = [c.get("subnet") for c in ipam_cfg if isinstance(c, dict)]
    assert subnet in subnets, f"Network {net_name} missing subnet {subnet}, got {subnets}"
app_ipam = networks.get("app", {}).get("ipam", {}).get("config", [])
assert app_ipam and app_ipam[0].get("ip_range") == "172.28.20.128/25", (
    f"Expected networks.app.ipam.config[0].ip_range == 172.28.20.128/25, got {app_ipam}"
)
assert app_ipam[0].get("gateway") == "172.28.20.1", (
    f"Expected networks.app.ipam.config[0].gateway == 172.28.20.1, got {app_ipam}"
)
assert networks["data"].get("internal") is True, f"networks.data.internal must be true, got {networks.get('data')}"

caddy = services["caddy"]
caddy_env = caddy.get("environment", {})
assert "ADMIN_ALLOWED_IPS" in caddy_env and caddy_env.get("ADMIN_ALLOWED_IPS") == "203.0.113.10/32", (
    f"Expected ADMIN_ALLOWED_IPS forwarded to prod caddy, got {caddy_env}"
)
assert caddy_env.get("ZC_ADMIN_DIR") == "narvin_ctrl_9x", (
    f"Expected ZC_ADMIN_DIR=narvin_ctrl_9x forwarded to prod caddy, got {caddy_env}"
)
caddy_nets = caddy.get("networks", {})
assert set(caddy_nets.keys()) == {"edge", "app"}, f"Caddy networks must be edge and app, got {set(caddy_nets.keys())}"
assert caddy_nets.get("app", {}).get("ipv4_address") == "172.28.20.2", (
    f"Expected caddy app ipv4_address 172.28.20.2, got {caddy_nets}"
)
assert caddy.get("read_only") is True
assert "ALL" in caddy.get("cap_drop", [])
assert "NET_BIND_SERVICE" in caddy.get("cap_add", [])
assert "no-new-privileges:true" in caddy.get("security_opt", [])
caddy_ports = caddy.get("ports", [])
assert any(str(p.get("published")) == "18080" and str(p.get("target")) == "80" for p in caddy_ports), f"Missing parameterized HTTP port: {caddy_ports}"
assert any(str(p.get("published")) == "18443" and str(p.get("target")) == "443" and p.get("protocol", "tcp") == "tcp" for p in caddy_ports), f"Missing parameterized HTTPS TCP port: {caddy_ports}"
assert any(str(p.get("published")) == "18443" and str(p.get("target")) == "443" and p.get("protocol") == "udp" for p in caddy_ports), f"Missing parameterized HTTPS UDP port: {caddy_ports}"
caddy_mounts = {v.get("target"): v for v in caddy.get("volumes", []) if isinstance(v, dict)}
assert "Caddyfile.prod" in caddy_mounts.get("/etc/caddy/Caddyfile", {}).get("source", "")
assert "/data" in caddy_mounts and "/config" in caddy_mounts

mariadb = services["mariadb"]
db_nets = mariadb.get("networks", {})
db_ports = mariadb.get("ports", [])
assert set(db_nets.keys()) == {"data"}, f"MariaDB must attach ONLY to data, got {db_nets}"
assert not db_ports, f"MariaDB must have ZERO published ports in prod, got {db_ports}"
assert "ALL" in mariadb.get("cap_drop", [])
for cap in ["CHOWN", "DAC_OVERRIDE", "FOWNER", "SETGID", "SETUID"]:
    assert cap in mariadb.get("cap_add", []), f"MariaDB missing cap_add {cap}"
assert "no-new-privileges:true" in mariadb.get("security_opt", [])

zencart = services["zencart"]
zc_nets = zencart.get("networks", {})
zc_ports = zencart.get("ports", [])
assert set(zc_nets.keys()) == {"app", "data"}, f"Zencart networks must be app and data, got {zc_nets}"
assert not zc_ports, f"Zencart must have ZERO published ports, got {zc_ports}"
assert zencart.get("read_only") is True
assert "ALL" in zencart.get("cap_drop", [])
assert "no-new-privileges:true" in zencart.get("security_opt", [])
assert zencart.get("build", {}).get("target") == "prod"
assert zencart.get("build", {}).get("args", {}).get("ZC_ADMIN_DIR") == "narvin_ctrl_9x"
assert zencart.get("environment", {}).get("APP_ENV") == "production"

zc_mounts = {v.get("target"): v for v in zencart.get("volumes", []) if isinstance(v, dict)}
required_rw_dirs = [
    "/var/www/html/images",
    "/var/www/html/logs",
    "/var/www/html/cache",
    "/var/www/html/media",
    "/var/www/html/pub",
    "/var/www/html/download",
    "/var/www/html/includes/languages/english/html_includes",
]
for d in required_rw_dirs:
    assert d in zc_mounts, f"Zencart missing persistent mount {d}"
    assert zc_mounts[d].get("type") == "volume", f"Expected named volume for {d}, got {zc_mounts[d]}"

zc_tmpfs = zencart.get("tmpfs", [])
tmpfs_str = " ".join(str(t) for t in zc_tmpfs)
for tp in ["/tmp", "/var/run/apache2", "/var/lock/apache2"]:
    assert tp in tmpfs_str, f"Zencart missing tmpfs mount {tp}: {zc_tmpfs}"
assert "uid=33" in tmpfs_str and "gid=33" in tmpfs_str, f"Apache tmpfs mounts should specify uid=33,gid=33: {zc_tmpfs}"
assert "nodev" in tmpfs_str and "size=64m" in tmpfs_str and "size=8m" in tmpfs_str, (
    f"tmpfs mounts should specify size= caps and nodev: {zc_tmpfs}"
)
' <<<"$prod_json" || fail "Rendered prod Compose assertions failed"

# 7. Verify prod config requires ZC_ADMIN_DIR
grep -v '^ZC_ADMIN_DIR=' "$TMP_DIR/.env" > "$TMP_DIR/.env.no_admin"
set +e
SECRETS_DIR="$TMP_DIR/secrets" \
  "${COMPOSE_ARR[@]}" \
  --env-file "$TMP_DIR/.env.no_admin" \
  -f compose.yaml \
  -f compose.prod.yaml \
  config -q >/dev/null 2>&1
no_admin_rc=$?
set -e
[[ "$no_admin_rc" -ne 0 ]] || fail "Prod Compose config should fail when ZC_ADMIN_DIR is unset"

pass "Rendered prod config validates cleanly and meets all segmentation, env forwarding & hardening assertions"

echo "ALL COMPOSE CONFIG TESTS PASSED"
