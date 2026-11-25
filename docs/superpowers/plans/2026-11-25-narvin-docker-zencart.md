# Narvin Secure Docker Architecture (Zen Cart + Microservices) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Build a security-hardened, multi-environment (`dev` and `prod`) Docker Compose platform rooted at `/Volumes/ExternalOffice/Projectes/Narvin` that runs Zen Cart v3.0.0-dev from the clean `zencart/` fork clone (on a new `development` branch) with Caddy 2, PHP 8.4 + Apache 2.4, and MariaDB 11.4 LTS, structured to plug in future microservices such as Manticore Search.

**Architecture:** Platform orchestration lives at `Narvin/` (`compose.yaml`, `compose.dev.yaml`, `compose.prod.yaml`, `infra/`, `secrets/`, `services/`, `scripts/`, `Makefile`) while `Narvin/zencart/` stays an untouched independent git clone. Traffic flows across three segmented IPAM networks (`edge` `172.28.10.0/24` → Caddy fixed IP `172.28.20.2` on `app` `172.28.20.0/24` → Zen Cart on port `8080` → MariaDB on `internal: true` `data` `172.28.30.0/24`), using a multi-stage `php:8.4-apache-bookworm` image that preserves all 17 native Zen Cart `.htaccess` rules while enforcing non-root execution, `read_only` rootfs, Docker secrets, and renamed admin directory in production.

**Tech Stack:** Docker Engine, Docker Compose v2 (`docker compose` / `docker-compose` v2.30+), Caddy 2 (`caddy:2-alpine`), PHP 8.4 + Apache 2.4 (`php:8.4-apache-bookworm`), MariaDB 11.4 LTS (`mariadb:11.4`), Mailpit (`axllent/mailpit`), GNU Make, Bash.

**Spec:** `docs/superpowers/specs/2026-11-25-narvin-docker-zencart-design.md`

## Global Constraints

- `zencart/` MUST remain a clean, unmodified git clone of `NilEsteveSerra/zencart` (no Narvin Docker/infra files inside `zencart/`); create branch `development` from `production` inside `zencart/`.
- PHP version parameterized via `ARG PHP_VERSION=8.4` (compatible with Zen Cart 3.0.0-dev PHP 8.3–8.5) with required extensions: `mysqli`, `pdo_mysql`, `zip`, `intl`, `mbstring`, `fileinfo`, `gd` (jpeg/webp/freetype), `zlib`, `openssl`, `curl`, `xml`, `json`, `opcache`.
- Apache 2.4 MUST run as non-root on port `8080` with `AllowOverride Limit Options Indexes FileInfo` and modules `rewrite`, `headers`, `deflate`, `expires`, `remoteip` so all 17 Zen Cart `.htaccess` files remain enforced.
- Database MUST be `mariadb:11.4` attached ONLY to `data` (`172.28.30.0/24`, `internal: true`), with zero host ports in `compose.yaml` and `compose.prod.yaml` (dev-only optional `127.0.0.1` binding).
- Caddy fixed IP on `app` (`172.28.20.0/24`) MUST be `172.28.20.2`; Zen Cart `TRUSTED_PROXIES` and Apache `RemoteIPInternalProxy` MUST trust ONLY `172.28.20.2`.
- Caddy acts as direct internet edge by default (`trusted_proxies` disabled in `Caddyfile.prod`), with a documented optional snippet for Cloudflare/CDN.
- Credentials MUST use Docker Compose `secrets:` (`db_root_password`, `db_app_password` from gitignored `secrets/*.txt`) — zero plaintext passwords in git, Dockerfile, or container `ENV`.
- Production Zen Cart image MUST exclude `.git`, `zc_install`, `not_for_release`, `.github`, `.agents`, `.ai`, `.claude`, `docs`, `extras`, test/dev configs; MUST rename `admin/` via validated `ARG ZC_ADMIN_DIR` (rejecting empty or `admin`); MUST run `read_only: true`, `cap_drop: [ALL]`, `no-new-privileges:true`, `includes/configure.php` mode `0444`, and `disable_functions = exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,dl,show_source`.
- `Makefile` MUST auto-detect `docker compose` plugin or standalone `docker-compose` v2 binary.

## Review Focus

1. **Accidental DB wipe in production (`scripts/db-init-prod.sh`):** Running schema initialization against a database that already contains tables must abort with non-zero exit unless `--force` is explicitly provided — pinned by test in Task 2.
2. **Unsafe or default admin directory in production (`ARG ZC_ADMIN_DIR`):** Building the `prod` image with `ZC_ADMIN_DIR` empty, equal to `admin`, or containing path-traversal/special characters (`/`, `..`, spaces) must fail the build immediately — pinned by test in Task 3.
3. **Dotfile blocking breaking Let's Encrypt ACME (`Caddyfile.prod`):** Blocking `/.*` at the edge must explicitly allow `/.well-known/acme-challenge/*` so certificate renewal never breaks — pinned by test in Task 4.
4. **Silent `.htaccess` bypass in Apache:** Zen Cart renders even if `AllowOverride` is wrong, leaving `includes/`, `logs/`, and uploaded `.php` files in `images/` exposed; live HTTP requests must verify `403` on `/includes/version.php`, `/logs/`, and a test `.php` in `images/` — pinned by test in Task 6.
5. **Empty persistent `images/` volume under `read_only: true` in prod:** First boot with a fresh named volume masks built-in Zen Cart images; `entrypoint.sh` must seed empty volumes from `/opt/zencart-seed/` without writing to the read-only rootfs — pinned by test in Task 6.

---

### Task 1: `development` Branch + Narvin Workspace Scaffolding, `.gitignore`, `.env.example`, and Secrets Tooling

**Files:**
- Modify git branch only: `zencart/` (create & checkout branch `development` from `production`, no file changes)
- Create: `.gitignore`
- Create: `.env.example`
- Create: `secrets/.gitkeep`
- Create: `secrets/README.md`
- Create: `scripts/init-secrets.sh`
- Create: `services/README.md`
- Test: `tests/test_workspace_and_secrets.sh`

**Interfaces:**
- Consumes: Clean `zencart/` repo on `production` branch.
- Produces:
  - `zencart/` checked out on `development` branch (clean working tree).
  - `.env.example` defining exact env var names consumed by Tasks 2–5: `SITE_DOMAIN`, `ACME_EMAIL`, `PHP_VERSION`, `DB_NAME`, `DB_USER`, `DEV_DB_PORT`, `ZC_ADMIN_DIR`, `XDEBUG_MODE`, `ADMIN_ALLOWED_IPS`.
  - `scripts/init-secrets.sh [--force]` creating `secrets/db_root_password.txt` and `secrets/db_app_password.txt` with mode `0600` (32+ random bytes, no trailing newline issues).
  - `services/README.md` documenting the `compose.yaml` `include:` pattern for `services/manticore/compose.yaml` attaching to `data` and `app`.

- [ ] **Step 1: Write failing verification test `tests/test_workspace_and_secrets.sh`**

Assert:
- `git -C zencart rev-parse --abbrev-ref HEAD` equals `development` and `git -C zencart status --porcelain` is empty.
- `.gitignore` contains entries ignoring `zencart/`, `.env`, `secrets/*.txt`, `backups/`.
- `.env.example` defines `SITE_DOMAIN=`, `ACME_EMAIL=`, `PHP_VERSION=`, `DB_NAME=`, `DB_USER=`, `DEV_DB_PORT=`, `ZC_ADMIN_DIR=`, `XDEBUG_MODE=`, `ADMIN_ALLOWED_IPS=`.
- Running `scripts/init-secrets.sh` in a temporary directory creates `db_root_password.txt` and `db_app_password.txt` with `0600` permissions and length >= 32, and a second run without `--force` preserves the exact original values while `--force` rotates them.
- `services/README.md` documents `include:` and `manticore` attachment to `data`/`app`.

- [ ] **Step 2: Run test to verify it fails**

Run: `bash tests/test_workspace_and_secrets.sh`
Expected: FAIL (missing branch `development` and files).

- [ ] **Step 3: Create branch `development` in `zencart/` and implement scaffolding files**

- Run `git -C zencart checkout -b development production`.
- Write `.gitignore` (ignoring `zencart/`, `.env`, `secrets/*.txt`, `secrets/*.pem`, `backups/`, `.DS_Store`, `*.log`).
- Write `.env.example` with safe defaults (`SITE_DOMAIN=localhost`, `ACME_EMAIL=admin@example.com`, `PHP_VERSION=8.4`, `DB_NAME=zencart`, `DB_USER=zencart_app`, `DEV_DB_PORT=3306`, `ZC_ADMIN_DIR=change_me_admin_panel`, `XDEBUG_MODE=off`, `ADMIN_ALLOWED_IPS=`).
- Write `secrets/.gitkeep` and `secrets/README.md` (manual `openssl rand` and `scripts/init-secrets.sh` usage).
- Write executable `scripts/init-secrets.sh` supporting optional target dir env `SECRETS_DIR` (default `./secrets`) and `--force`, generating secrets with `openssl rand -base64 32 | tr -d '\n'` and `chmod 600`.
- Write `services/README.md` showing a concrete `services/manticore/compose.yaml` example wired into `data` and `app` via Compose `include:`.

- [ ] **Step 4: Run test to verify it passes**

Run: `bash tests/test_workspace_and_secrets.sh`
Expected: PASS (exit code 0, all assertions OK).

---

### Task 2: Hardened MariaDB 11.4 LTS Config and Production Schema/Backup Scripts

**Files:**
- Create: `infra/mariadb/conf.d/zencart.cnf`
- Create: `scripts/db-init-prod.sh`
- Create: `scripts/db-backup.sh`
- Test: `tests/test_mariadb_config.sh`

**Interfaces:**
- Consumes: `.env` (`DB_NAME`, `DB_USER`), Docker Compose service `mariadb` with secrets `/run/secrets/db_app_password` and `/run/secrets/db_root_password`, SQL files under `zencart/zc_install/sql/install/` (`mysql_zencart.sql`, `mysql_utf8.sql`, `zero_dates_cleanup.sql`).
- Produces:
  - `infra/mariadb/conf.d/zencart.cnf` mounted into `/etc/mysql/conf.d/zencart.cnf:ro`.
  - `scripts/db-init-prod.sh [--force]` for safe one-off production schema initialization without `zc_install`.
  - `scripts/db-backup.sh` writing timestamped gzipped SQL dumps into `backups/` with `0600` permissions.

- [ ] **Step 1: Write failing verification test `tests/test_mariadb_config.sh`**

Assert:
- `infra/mariadb/conf.d/zencart.cnf` defines `character-set-server = utf8mb4`, `collation-server = utf8mb4_unicode_ci`, `local_infile = 0`, `skip-name-resolve`, `symbolic-links = 0`, and `sql_mode`.
- `bash -n scripts/db-init-prod.sh` and `bash -n scripts/db-backup.sh` pass with zero syntax errors; both are executable.
- Neither file embeds plaintext passwords or passes password literals via CLI arguments visible in host `ps` (password is read inside the container from `/run/secrets/db_app_password` via `MYSQL_PWD`).
- **Review Focus #1 test:** Running `scripts/db-init-prod.sh` with a mocked compose command that reports `table_count=5` exits non-zero with a clear refusal message when `--force` is omitted, and proceeds when `--force` is passed.

- [ ] **Step 2: Run test to verify it fails**

Run: `bash tests/test_mariadb_config.sh`
Expected: FAIL (missing `zencart.cnf` and scripts).

- [ ] **Step 3: Implement `infra/mariadb/conf.d/zencart.cnf`, `scripts/db-init-prod.sh`, and `scripts/db-backup.sh`**

- `zencart.cnf`: `[mysqld]` section enforcing `utf8mb4`, `local_infile = 0`, `skip-name-resolve`, `symbolic-links = 0`, `innodb_file_per_table = 1`, and Zen Cart 3.0-compatible `sql_mode = STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION`.
- `db-init-prod.sh`: supports injectable `COMPOSE_CMD` for testability, checks existing table count in `${DB_NAME}` before importing, aborts unless `--force`, imports `mysql_zencart.sql`, `mysql_utf8.sql`, and `zero_dates_cleanup.sql` in order using in-container `MYSQL_PWD="$(cat /run/secrets/db_app_password)"`.
- `db-backup.sh`: ensures `backups/` exists (`chmod 700`), creates `backups/${DB_NAME}_YYYYMMDD-HHMMSS.sql.gz` with `umask 077`, runs `mariadb-dump --single-transaction --quick` using in-container `/run/secrets/db_app_password`.

- [ ] **Step 4: Run test to verify it passes**

Run: `bash tests/test_mariadb_config.sh`
Expected: PASS (exit code 0).

---

### Task 3: Multi-Stage Hardened Zen Cart Image (`base` → `dev` / `prod`), Apache, PHP, `configure.prod.php`, and Entrypoint

**Files:**
- Create: `.dockerignore`
- Create: `infra/zencart/Dockerfile`
- Create: `infra/zencart/apache/000-default.conf`
- Create: `infra/zencart/apache/security.conf`
- Create: `infra/zencart/php/php.base.ini`
- Create: `infra/zencart/php/php.dev.ini`
- Create: `infra/zencart/php/php.prod.ini`
- Create: `infra/zencart/configure.prod.php`
- Create: `infra/zencart/entrypoint.sh`
- Test: `tests/test_zencart_image.sh`

**Interfaces:**
- Consumes: `./zencart/` build context (read-only), `ARG PHP_VERSION=8.4`, `ARG ZC_ADMIN_DIR`, runtime env `SITE_DOMAIN`, `DB_HOST=mariadb`, `DB_NAME`, `DB_USER`, runtime secret `/run/secrets/db_app_password`, trusted proxy IP `172.28.20.2`.
- Produces:
  - Docker build targets `dev` and `prod` listening on container port `8080` as non-root `www-data`.
  - `/opt/zencart-seed/images` and `/opt/zencart-seed/html_includes` inside `prod` image for first-run seeding of empty named volumes under `read_only: true`.
  - `/var/www/html/includes/configure.php` (mode `0444`) in `prod` image reading `/run/secrets/db_app_password`.

- [ ] **Step 1: Write failing verification test `tests/test_zencart_image.sh`**

Assert:
- `php -l` (inside container or host) passes on `infra/zencart/configure.prod.php`; `bash -n infra/zencart/entrypoint.sh` passes.
- **Review Focus #2 tests:**
  - `docker build -f infra/zencart/Dockerfile --target prod --build-arg ZC_ADMIN_DIR=admin .` FAILS (non-zero exit).
  - `docker build -f infra/zencart/Dockerfile --target prod --build-arg ZC_ADMIN_DIR="" .` FAILS.
  - `docker build -f infra/zencart/Dockerfile --target prod --build-arg ZC_ADMIN_DIR="../bad" .` FAILS.
- Building `--target prod --build-arg ZC_ADMIN_DIR=narvin_ctrl_9x` succeeds.
- Inspecting built `prod` image via `docker run --rm --entrypoint ""`:
  - `id -u` is non-zero (`www-data`, UID 33).
  - `php -m` contains `mysqli`, `pdo_mysql`, `zip`, `intl`, `mbstring`, `fileinfo`, `gd`, `zlib`, `openssl`, `curl`, `xml`, `json`, `Zend OPcache`.
  - `/var/www/html/zc_install`, `/var/www/html/.git`, `/var/www/html/admin`, `/var/www/html/not_for_release`, `/var/www/html/composer.json` do NOT exist.
  - `/var/www/html/narvin_ctrl_9x/index.php` exists.
  - `stat -c %a /var/www/html/includes/configure.php` equals `444`.
  - `php -r 'echo ini_get("disable_functions");'` includes `exec` and `shell_exec`; `ini_get("display_errors")` is empty/`0`; `ini_get("expose_php")` is empty/`0`.
  - `/opt/zencart-seed/images` exists and is non-empty.
- Building `--target dev` succeeds and `composer --version` works.

- [ ] **Step 2: Run test to verify it fails**

Run: `bash tests/test_zencart_image.sh`
Expected: FAIL (Dockerfile and config files missing).

- [ ] **Step 3: Implement `.dockerignore`, Apache/PHP configs, `configure.prod.php`, `entrypoint.sh`, and `infra/zencart/Dockerfile`**

- `.dockerignore`: ignore `.git`, `secrets`, `backups`, `docs`, `tests`, `zencart/.git`, `zencart/not_for_release`, `zencart/.github`, `zencart/.agents`, `zencart/.ai`, `zencart/.claude`, `zencart/docs`, `zencart/extras`, `zencart/phpunit.xml`, `zencart/phpstan*`, `zencart/infection.json5`, `zencart/AGENTS.md`, `zencart/CLAUDE*.md`, `zencart/includes/configure.php`, `zencart/includes/local/configure.php`.
- `infra/zencart/apache/000-default.conf` & `security.conf`: `Listen 8080`, `DocumentRoot /var/www/html`, `<Directory /var/www/html>` with `Options -Indexes +FollowSymLinks`, `AllowOverride Limit Options Indexes FileInfo`, `Require all granted`; `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`; `RemoteIPHeader X-Forwarded-For`, `RemoteIPInternalProxy 172.28.20.2`; disable `autoindex` and `status`.
- `infra/zencart/php/`:
  - `php.base.ini`: `expose_php = Off`, `session.auto_start = 0`, `session.cookie_httponly = 1`, `session.cookie_samesite = Lax`, `session.use_strict_mode = 1`, `allow_url_include = Off`, `memory_limit = 256M`, `upload_max_filesize = 20M`, `post_max_size = 25M`.
  - `php.dev.ini`: `display_errors = On`, `error_reporting = E_ALL`, `opcache.validate_timestamps = 1`.
  - `php.prod.ini`: `display_errors = Off`, `log_errors = On`, `error_log = /dev/stderr`, `session.cookie_secure = 1`, `opcache.enable = 1`, `opcache.validate_timestamps = 0`, `disable_functions = exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,dl,show_source`.
- `infra/zencart/configure.prod.php`: reads password from `/run/secrets/db_app_password` (`trim(file_get_contents(...))`), sets `HTTP_SERVER` from `getenv('SITE_DOMAIN')` prefixed with `https://`, `DIR_WS_CATALOG = '/'`, `DIR_FS_CATALOG = '/var/www/html/'`, `DB_TYPE = 'mysql'`, `DB_PREFIX = ''`, `DB_CHARSET = 'utf8mb4'`, `DB_SERVER = getenv('DB_HOST') ?: 'mariadb'`, `DB_SERVER_USERNAME = getenv('DB_USER')`, `DB_DATABASE = getenv('DB_NAME')`, `SQL_CACHE_METHOD = 'database'`, `TRUSTED_PROXIES = ['172.28.20.2']`, `SESSION_STORAGE = 'database'`.
- `infra/zencart/entrypoint.sh`: if `/opt/zencart-seed/images` exists and `/var/www/html/images` is empty, copies seed files into the mounted volume (same for `html_includes`); in prod mode (`APP_ENV=production`) fails fast if `/run/secrets/db_app_password` is missing or unreadable; finishes with `exec apache2-foreground`.
- `infra/zencart/Dockerfile`:
  - `base`: `FROM php:${PHP_VERSION}-apache-bookworm`; install Debian libs (`libicu-dev`, `libzip-dev`, `libpng-dev`, `libjpeg62-turbo-dev`, `libwebp-dev`, `libfreetype6-dev`) + compile/enable `mysqli`, `pdo_mysql`, `zip`, `intl`, `gd`, `opcache`; clean apt cache; enable Apache mods (`rewrite`, `headers`, `deflate`, `expires`, `remoteip`), disable `status` and `autoindex`; configure Apache port `8080` and `/var/run/apache2` + `/var/lock/apache2` owned by `www-data`; copy base Apache/PHP configs and `entrypoint.sh`; set `USER www-data`, `EXPOSE 8080`.
  - `dev`: from `base`, temporarily `USER root` to install Composer binary and Xdebug PECL extension (default `XDEBUG_MODE=off`) + copy `php.dev.ini`, back to `USER www-data`.
  - `prod`: from `base`, temporarily `USER root`, validate `ARG ZC_ADMIN_DIR` against `^[A-Za-z0-9_-]+$` and `!= admin`, copy `./zencart` to `/var/www/html`, remove `zc_install`, `composer.json`, `composer.lock`, rename `admin` → `${ZC_ADMIN_DIR}`, copy seed dirs to `/opt/zencart-seed/`, copy `configure.prod.php` to `/var/www/html/includes/configure.php` (`chmod 0444`), set ownership `root:www-data` (code read-only for `www-data`, writable dirs owned by `www-data`), copy `php.prod.ini`, set `ENV APP_ENV=production`, switch back to `USER www-data`.

- [ ] **Step 4: Run test to verify it passes**

Run: `bash tests/test_zencart_image.sh`
Expected: PASS (exit code 0).

---

### Task 4: Caddy 2 Hardened Reverse Proxy (`Caddyfile.dev`, `Caddyfile.prod`, `services.d/`)

**Files:**
- Create: `infra/caddy/Caddyfile.dev`
- Create: `infra/caddy/Caddyfile.prod`
- Create: `infra/caddy/services.d/.gitkeep`
- Create: `infra/caddy/services.d/README.md`
- Test: `tests/test_caddy_config.sh`

**Interfaces:**
- Consumes: `SITE_DOMAIN`, `ACME_EMAIL`, `ZC_ADMIN_DIR`, `ADMIN_ALLOWED_IPS`, upstream `zencart:8080`.
- Produces: Validated Caddy configs mounted read-only at `/etc/caddy/Caddyfile` plus extensible `/etc/caddy/services.d/*.caddy` drop-in directory.

- [ ] **Step 1: Write failing verification test `tests/test_caddy_config.sh`**

Assert:
- `docker run --rm -e SITE_DOMAIN=localhost -v "$PWD/infra/caddy/Caddyfile.dev:/etc/caddy/Caddyfile:ro" -v "$PWD/infra/caddy/services.d:/etc/caddy/services.d:ro" caddy:2-alpine caddy validate --config /etc/caddy/Caddyfile` succeeds.
- `docker run --rm -e SITE_DOMAIN=shop.example.com -e ACME_EMAIL=ops@example.com -e ZC_ADMIN_DIR=narvin_ctrl_9x -v "$PWD/infra/caddy/Caddyfile.prod:/etc/caddy/Caddyfile:ro" -v "$PWD/infra/caddy/services.d:/etc/caddy/services.d:ro" caddy:2-alpine caddy validate --config /etc/caddy/Caddyfile` succeeds.
- `Caddyfile.prod` contains HSTS, `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `-Server`, `-X-Powered-By`, `/zc_install*` block, and does NOT enable `trusted_proxies` actively (only commented optional Cloudflare snippet).
- **Review Focus #3 test:** Verify `Caddyfile.prod` dotfile blocker matcher explicitly excludes `/.well-known/acme-challenge/*` (verified via adapted JSON config inspection from `caddy adapt`).

- [ ] **Step 2: Run test to verify it fails**

Run: `bash tests/test_caddy_config.sh`
Expected: FAIL (Caddyfiles missing).

- [ ] **Step 3: Implement `Caddyfile.dev`, `Caddyfile.prod`, and `infra/caddy/services.d/README.md`**

- `Caddyfile.dev`: global `local_certs`; site `{$SITE_DOMAIN:localhost}` with `tls internal`, `encode zstd gzip`, `import /etc/caddy/services.d/*.caddy`, `reverse_proxy zencart:8080`.
- `Caddyfile.prod`: global `{ email {$ACME_EMAIL} # Direct internet edge: trusted_proxies intentionally omitted ... }`; site `{$SITE_DOMAIN}` with security headers, `request_body { max_size 25MB }`, `@blocked` matcher for `/zc_install*`, `*.sql`, `*.bak`, `*.log`, and `@dotfiles` matcher (`path /.*` + `not path /.well-known/acme-challenge/*`) returning `403`, optional commented IP allowlist block for `/{$ZC_ADMIN_DIR}/*`, `import /etc/caddy/services.d/*.caddy`, `reverse_proxy zencart:8080`.
- `infra/caddy/services.d/README.md`: short example showing how a future HTTP microservice on `app` adds a route snippet.

- [ ] **Step 4: Run test to verify it passes**

Run: `bash tests/test_caddy_config.sh`
Expected: PASS (exit code 0).

---

### Task 5: Modular Docker Compose Stack (`compose.yaml`, `compose.dev.yaml`, `compose.prod.yaml`) and `Makefile`

**Files:**
- Create: `compose.yaml`
- Create: `compose.dev.yaml`
- Create: `compose.prod.yaml`
- Create: `Makefile`
- Test: `tests/test_compose_config.sh`

**Interfaces:**
- Consumes: `.env`, `secrets/db_root_password.txt`, `secrets/db_app_password.txt`, `infra/caddy/*`, `infra/zencart/Dockerfile`, `infra/mariadb/conf.d/zencart.cnf`, `scripts/*.sh`.
- Produces:
  - Validated `dev` and `prod` Compose stacks with segmented networks (`edge` `172.28.10.0/24`, `app` `172.28.20.0/24` with Caddy static IP `172.28.20.2`, `data` `172.28.30.0/24` with `internal: true`).
  - `Makefile` targets: `init`, `dev-up`, `dev-down`, `prod-build`, `prod-up`, `prod-down`, `logs`, `db-init-prod`, `db-backup`, `validate`, `test`.

- [ ] **Step 1: Write failing verification test `tests/test_compose_config.sh`**

Assert (using temp `.env` + temp secret files so host state isn't required):
- Rendered dev config (`compose.yaml` + `compose.dev.yaml`) validates cleanly and includes `caddy`, `zencart`, `mariadb`, `mailpit`.
- Rendered prod config (`compose.yaml` + `compose.prod.yaml`) validates cleanly and:
  - Includes ONLY `caddy`, `zencart`, `mariadb` (no `mailpit`).
  - `networks.data.internal` is `true` and subnet is `172.28.30.0/24`.
  - `services.caddy.networks.app.ipv4_address` is `172.28.20.2`.
  - `services.mariadb` is attached ONLY to `data` and has ZERO published ports.
  - `services.zencart` has ZERO published ports, `read_only: true`, `cap_drop` contains `ALL`, `security_opt` contains `no-new-privileges:true`, mounts `/var/www/html/images`, `/var/www/html/logs`, `/var/www/html/cache`, `/var/www/html/media`, `/var/www/html/pub`, `/var/www/html/download`, `/var/www/html/includes/languages/english/html_includes`.
  - `services.caddy` has `read_only: true`, `cap_drop` contains `ALL`, `cap_add` contains `NET_BIND_SERVICE`.
- `make -n validate` succeeds using detected Compose binary.

- [ ] **Step 2: Run test to verify it fails**

Run: `bash tests/test_compose_config.sh`
Expected: FAIL (Compose files and Makefile missing).

- [ ] **Step 3: Implement `compose.yaml`, `compose.dev.yaml`, `compose.prod.yaml`, and `Makefile`**

- `compose.yaml`: base services (`caddy`, `zencart`, `mariadb`), healthchecks (`mariadb` via `healthcheck.sh --connect --innodb_initialized`, `zencart` via `curl -fsS http://127.0.0.1:8080/nddbc.html || exit 1`), `secrets:` (`db_root_password`, `db_app_password`), explicit IPAM `networks:` (`edge`, `app`, `data`), and commented `include:` placeholder for `services/manticore/compose.yaml`.
- `compose.dev.yaml`: `zencart` target `dev`, `./zencart:/var/www/html`, `XDEBUG_MODE`, `Caddyfile.dev`, `mailpit` (`axllent/mailpit` on `app` with `127.0.0.1:8025:8025`), `mariadb` `127.0.0.1:${DEV_DB_PORT:-3306}:3306`.
- `compose.prod.yaml`: `zencart` target `prod` (`ZC_ADMIN_DIR` arg), `Caddyfile.prod`, `ports: ["80:80", "443:443", "443:443/udp"]`, `read_only: true`, `tmpfs` (`/tmp`, `/var/run/apache2`, `/var/lock/apache2`), persistent named volumes for the 7 writable Zen Cart dirs + `caddy_data`/`caddy_config`, `cap_drop: [ALL]`, `no-new-privileges:true`, resource limits (`mem_limit`, `pids_limit`), `restart: unless-stopped`.
- `Makefile`: auto-detects `docker compose` vs `docker-compose`, implements all targets cleanly with safety checks (e.g., `prod-up` checks `.env` and `secrets/*.txt` exist before running).

- [ ] **Step 4: Run test to verify it passes**

Run: `bash tests/test_compose_config.sh`
Expected: PASS (exit code 0).

---

### Task 6: End-to-End Runtime Security & Functional Verification Suite

**Files:**
- Create: `tests/test_e2e_security.sh`

**Interfaces:**
- Consumes: Complete Narvin Docker stack (`compose.yaml`, `compose.dev.yaml`, `compose.prod.yaml`, `infra/`, `scripts/`, `Makefile`).
- Produces: Automated E2E security & smoke test suite proving dev and prod stacks work and enforce every security invariant.

- [ ] **Step 1: Write `tests/test_e2e_security.sh`**

Test script (using isolated temporary Compose project names `narvin-test-dev` and `narvin-test-prod` and `trap` cleanup so no test containers/volumes leak):
1. **Dev stack E2E:**
   - Starts dev stack on non-conflicting test ports or localhost; waits for `mariadb` and `zencart` healthy.
   - Verifies HTTPS request through Caddy to `/zc_install/index.php` returns HTTP `200`.
   - **Review Focus #4 (`.htaccess` enforcement):** Verifies `GET /includes/version.php` returns `403`, `GET /logs/` returns `403`, and creating a temporary file in `images/` or checking blocked extension confirms `.htaccess` denies PHP execution.
   - Verifies `zencart` can connect to `mariadb` using `pdo_mysql` and `mysqli` with `/run/secrets/db_app_password`.
   - Verifies `mailpit` UI responds on `127.0.0.1:8025` (and is bound to `127.0.0.1`, not `0.0.0.0`).
2. **Prod stack E2E:**
   - Builds and starts prod stack (using a tiny test override for Caddy `tls internal` on `localhost` so ACME isn't called against a real domain during local test, while keeping all prod `Caddyfile.prod` headers/blocks/hardening).
   - Verifies `zencart` runs as non-root (`id -u != 0`), rootfs is read-only (`touch /var/www/html/test.php` fails), and **Review Focus #5:** `/var/www/html/images` is writable AND contains seeded assets copied from `/opt/zencart-seed/images` on first start.
   - Verifies `.htaccess` + Caddy security:
     - `GET /zc_install/` → `403`/`404`
     - `GET /.git/HEAD` → `403`
     - `GET /includes/configure.php` → `403`
     - `GET /admin/` → `404` (renamed to `$ZC_ADMIN_DIR`)
     - Placing a test `probe.php` inside the writable `images` volume and requesting `GET /images/probe.php` returns `403` (never executes PHP!).
     - Response headers include `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, and do NOT leak `X-Powered-By` or Apache version.
   - Verifies `mariadb` has NO outbound internet access (`data` network `internal: true`) and NO published host ports.
   - Verifies `zencart` trusts `X-Forwarded-Proto: https` ONLY from `172.28.20.2` (via PHP check invoking `\Zencart\Request\Request`).
3. **Repo cleanliness check:**
   - Verifies `git -C zencart rev-parse --abbrev-ref HEAD` is `development` and `git -C zencart status --porcelain` is empty.

- [ ] **Step 2: Run full verification suite**

Run: `make test` (runs all unit/config tests from Tasks 1–5 + `tests/test_e2e_security.sh`)
Expected: PASS (exit code 0 across all suites, zero leftover test containers/volumes).
