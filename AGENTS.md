# AGENTS.md — Narvin Platform

Guidance for AI coding agents working in `/Volumes/ExternalOffice/Projectes/Narvin`.

## 1. Repository Boundaries (Critical)

- **Narvin root (`Narvin/`)** is the **private** platform repository (`NilEsteveSerra/narvin` — Docker infrastructure, private templates/docs, and microservices).
- **`zencart/`** is an **independent public fork** (`NilEsteveSerra/zencart` — branches `master`, `production`, `development`) ignored by Narvin's `.gitignore`.
- **`custom/zc_plugins/`** is an **independent private repository** (`NilEsteveSerra/plugins-zencart`) ignored by Narvin's `.gitignore`. Commit and push plugin changes inside `custom/zc_plugins/`.
- **NEVER** put private plugins, private templates, secrets, or Narvin infrastructure inside `zencart/`.
- **NEVER** delete `zencart/zc_install/` or rename `zencart/admin/` in Git:
  - In **dev**, `zencart/includes/configure.php` (gitignored) sets `ADMIN_BLOCK_WARNING_OVERRIDE = 'true'` so `/admin/` works without deleting `zc_install/`.
  - In **prod**, `infra/zencart/Dockerfile` removes `zc_install/` and renames `admin/` → `${ZC_ADMIN_DIR}` during image build.

## 2. Where to Create Private Plugins & Templates (`custom/`)

All private Zen Cart extensions live under `custom/` (detailed in `custom/README.md`):

- **Plugins & Encapsulated Templates (recommended for Zen Cart 3.0):**
  - Path: `custom/zc_plugins/<PluginKey>/<version>/` (tracked in `NilEsteveSerra/plugins-zencart`, cloned at `custom/zc_plugins/`, with `manifest.php`, `catalog/`, `admin/`, following `zencart/zc_plugins/ResponsiveClassicPlugin`).
  - Example: `custom/zc_plugins/NarvinTheme/v1.0.0/` or `custom/zc_plugins/NarvinManticore/v1.0.0/`.
  - **Versioning & Changelogs (`custom/AGENTS.md`):** Follow `custom/AGENTS.md` and the `versioning-zc-plugins` skill (`custom/.agents/skills/versioning-zc-plugins/SKILL.md`) whenever creating or modifying plugins under `custom/zc_plugins/`.
- **Classic Templates (only if not using `zc_plugins`):**
  - Path: `custom/templates/<template_name>/`.
  - Add `includes/templates/<template_name>/` to `zencart/.git/info/exclude` (local-only) so the empty mountpoint inside `zencart/` stays invisible to Git.

### Required Docker Wiring for Every New Plugin / Template
- **Development (`compose.dev.yaml`):** add an **individual** bind mount under `services.zencart.volumes`:
  ```yaml
  - ./custom/zc_plugins/<PluginKey>:/var/www/html/zc_plugins/<PluginKey>
  ```
  Never mount `./custom/zc_plugins` over `/var/www/html/zc_plugins` as a whole (that would hide Zen Cart's 6 built-in plugins). After updating `compose.dev.yaml`, run `make dev-up`.
- **Production (`infra/zencart/Dockerfile`):** automatic — `prod` stage copies `./custom/zc_plugins/` and `./custom/templates/` into `/var/www/html/`, strips `.git`/`.gitkeep`, and locks file ownership (`root:www-data`, `0750`/`0640`).

## 3. Where to Create Microservices (`services/`)

- Place each new microservice under `services/<name>/` with a `services/<name>/compose.yaml` included from `compose.yaml` (`include:`), following `services/README.md`.
- **Network attachment:**
  - `data` (`172.28.30.0/24`, `internal: true`): no internet egress — attach MariaDB and internal engines like Manticore Search here.
  - `app` (`172.28.20.0/24`, dynamic range `.128/25`): internal app-to-app and outbound gateway traffic (`172.28.20.2` is reserved for Caddy).
  - `edge` (`172.28.10.0/24`): Caddy only. Never publish database or internal microservice ports publicly.
- If a microservice exposes HTTP routes through Caddy, add a `handle` snippet under `infra/caddy/services.d/<name>.caddy` (see `infra/caddy/services.d/README.md`).

## 4. Zen Cart Coding & Security Standards

- Follow `zencart/AGENTS.md` and `zencart/CONVENTIONS.md` (PSR-12, `TABLE_*` and `FILENAME_*` constants, `zen_output_string_protected()` on output).
- Never modify core bootstrap files (`includes/application_top.php`, `admin/includes/application_top.php`, `includes/defined_paths.php`); use `zc_plugins`, observers/notifiers, and `extra_configures`/`init_includes` hooks.
- Never store passwords in `.env`, `compose*.yaml`, or Git — use `secrets/*.txt` via Docker `secrets:`.

## 5. Dev Tools & Verification

- **Dev endpoints:** Storefront/Admin `https://localhost/` (and `https://localhost/admin/`), Adminer `http://127.0.0.1:8081` (server `mariadb`), Mailpit `http://127.0.0.1:8025`.
- **Commands:** `make validate`, `make dev-up`, `make prod-build`, `make test` (or focused `bash tests/test_<suite>.sh`). Keep `git -C zencart status -sb` free of Narvin/private files.
