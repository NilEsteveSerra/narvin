# Diseño: Arquitectura Docker Segura para Narvin (Zen Cart + Microservicios)

- **Fecha:** 2026-11-25
- **Estado:** Aprobado
- **Alcance:** Proyecto completo (infraestructura Docker multi-entorno `dev` y `prod`)

## 1. Intención y Por Qué

Narvin es una plataforma de e-commerce basada en un fork propio de Zen Cart (`NilEsteveSerra/zencart`) ubicado en `/Volumes/ExternalOffice/Projectes/Narvin/zencart`, sobre la que se añadirán futuros microservicios (por ejemplo, Manticore Search).

El objetivo es crear una arquitectura Docker segura, modular y reproducible en la raíz de `Narvin/` que:
- Permita trabajar cómodamente en desarrollo local (macOS) sobre la rama `development` de Zen Cart.
- Pueda desplegarse directamente en producción (sobre la rama `production`) sin cambiar de arquitectura.
- Mantenga `zencart/` completamente limpio como clon Git independiente del fork, sin ensuciarlo con la orquestación global de la plataforma.
- Deje preparadas las redes, convenciones y puntos de extensión para conectar futuros microservicios como Manticore Search sin acoplarlos al core de Zen Cart.

## 2. Objetivos, No-Objetivos y Anti-Objetivos

### Objetivos
- Crear la rama `development` a partir de `production` dentro del repositorio `zencart/`.
- Orquestar toda la plataforma desde `Narvin/` mediante Docker Compose modular (`compose.yaml`, `compose.dev.yaml`, `compose.prod.yaml`) con soporte para módulos futuros en `services/` vía `include:`.
- Aplicar seguridad por capas (defense-in-depth): redes segmentadas (`edge`, `app`, `data`), contenedores sin privilegios (`non-root`, `cap_drop: ALL`, `no-new-privileges`), rootfs en modo solo lectura en producción, gestión de secretos mediante Docker secrets (nunca contraseñas en texto plano en Git o variables `ENV`), HTTPS automático con Caddy y endurecimiento de PHP/Apache/MariaDB.
- Preservar íntegramente las 17 reglas `.htaccess` nativas de Zen Cart que protegen `includes/`, `images/`, `logs/`, `cache/`, `download/`, etc.
- Garantizar buena experiencia en desarrollo: código montado en vivo desde `./zencart`, captura local de correos con Mailpit, Xdebug opcional desactivado por defecto, acceso a `zc_install` para instalación inicial y comandos simples en `Makefile`.

### No-Objetivos (fuera de esta fase)
- Implementar o configurar Manticore Search u otros microservicios ahora (solo se deja preparada la estructura `services/`, las redes y la documentación de integración).
- Orquestación multi-nodo (Kubernetes / Docker Swarm): el despliegue objetivo es un único host Docker Compose por entorno.
- Pipeline CI/CD remoto o backups automatizados hacia almacenamiento externo (S3/R2); solo se deja un comando/script base de backup local en `Makefile`.
- Migración de datos de una tienda existente (se parte de una instalación nueva de Zen Cart 3.0.0-dev).

### Anti-Objetivos (lo que haría fracasar el proyecto aunque arranque)
- Meter archivos de infraestructura de Narvin dentro del repositorio Git `zencart/`.
- Romper o ignorar las reglas `.htaccess` nativas de Zen Cart (permitiendo ejecutar PHP en `images/` o leer `logs/`/`includes/`).
- Exponer MariaDB (puerto 3306) o microservicios internos a internet en producción.
- Incluir `zc_install/`, `.git/`, herramientas de desarrollo o `display_errors=On` en la imagen de producción.
- Guardar credenciales reales, `.env` o `includes/configure.php` con secretos en Git.
- Ejecutar Apache/PHP como `root` dentro del contenedor o dejar el código fuente escribible en producción.

## 3. Restricciones Técnicas (verificadas en `zencart/`)

- **Versión de Zen Cart:** `v3.0.0-dev` (rama `production` creada desde `master` en `NilEsteveSerra/zencart`).
- **PHP:** Compatible con PHP 8.3–8.5 (`zencart/composer.json` y `zencart/zc_install/includes/systemChecks.yml`). Extensiones obligatorias/verificadas por el instalador: `mysqli`, `pdo_mysql` (crítica), `zip`, `intl`, `mbstring`, `fileinfo`, `gd` (con jpeg/webp/freetype), `zlib`, `openssl`, `curl`, `xml`, `json` y `opcache` para producción.
- **Servidor Web:** Apache 2.4 requerido para respetar los 17 archivos `.htaccess` del proyecto (`AllowOverride` con `AuthConfig Limit Options Indexes FileInfo`, módulos `rewrite`, `headers`, `deflate`, `expires`, `remoteip`, `setenvif`, `autoindex` para `IndexIgnore` con `Options -Indexes` bloqueando listados, y `authz_groupfile` para `AuthGroupFile` en `download/.htaccess`).
- **Configuración unificada v3.0:** Un único archivo `includes/configure.php` (ya ignorado por `zencart/.gitignore`) sirve tanto al catálogo como al panel admin.
- **Reverse Proxy y HTTPS:** `zencart/includes/classes/Request.php` soporta la constante `TRUSTED_PROXIES` (IPs exactas o CIDR) para aceptar `X-Forwarded-Proto: https` y la IP real del cliente solo desde el proxy de confianza.
- **Carpetas escribibles en ejecución:** `logs/`, `cache/`, `images/`, `media/`, `pub/`, `download/` y (opcionalmente para Define Pages) `includes/languages/english/html_includes/`. En desarrollo durante `zc_install`, también `includes/configure.php` y `zc_install/includes/nginx_conf/`.
- **Base de datos:** MariaDB 11 LTS (`mariadb:11.4`), compatible con Zen Cart 3.0 (`>= 10.2.7`) y con la futura indexación desde Manticore Search.

## 4. Enfoques Evaluados

1. **Opción A — Caddy + Zen Cart (`php:8.4-apache` multi-stage) + MariaDB 11 en redes segmentadas *(Elegida)***
   - *Trade-off:* Menor superficie de ataque, máxima fidelidad con los `.htaccess` de Zen Cart, HTTPS automático en dev y prod, y arquitectura muy limpia y mantenible. Menos automática que Traefik si algún día hubiera decenas de microservicios HTTP efímeros.
2. **Opción B — Traefik + Apache 2.4 y PHP-FPM 8.4 separados + MariaDB 11 *(Descartada)***
   - *Trade-off:* Autodescubrimiento por labels y aislamiento entre servidor web e intérprete PHP, pero añade más contenedores, volúmenes compartidos entre Apache y FPM y mayor complejidad operativa innecesaria en esta fase (especialmente cuando microservicios como Manticore serán internos).
3. **Opción C — Stack sin Reverse Proxy propio *(Descartada)***
   - *Trade-off:* Más ligero detrás de un proxy externo ya existente, pero impide levantar Narvin de forma autocontenida en producción y elimina el punto de entrada unificado para futuros microservicios.

**Por qué se eligió Opción A:** Confirmada explícitamente por el usuario junto con MariaDB 11; ofrece el mejor equilibrio entre endurecimiento de producción, compatibilidad nativa con Zen Cart 3.0 y extensibilidad modular hacia microservicios.

## 5. Arquitectura Detallada

### 5.1 Estructura de Directorios en `Narvin/`

```text
Narvin/
├── compose.yaml                 # Definición base: redes, servicios base, healthchecks, punto de `include:`
├── compose.dev.yaml             # Overlay desarrollo: bind mounts, target dev, Mailpit, puerto DB opcional en localhost
├── compose.prod.yaml            # Overlay producción: target prod inmutable, read_only, secrets, límites de recursos
├── .env.example                 # Plantilla de configuración no secreta (SITE_DOMAIN, ACME_EMAIL, ZC_ADMIN_DIR, etc.)
├── .gitignore                   # Ignora zencart/, .env, secrets/* (salvo README/.gitkeep), backups/
├── Makefile                     # Comandos operativos (dev-up, dev-down, prod-build, prod-up, logs, db-backup, check)
├── docs/superpowers/specs/      # Documentos de diseño
├── infra/
│   ├── caddy/
│   │   ├── Caddyfile.dev        # TLS local (`tls internal`), proxy a zencart:8080
│   │   ├── Caddyfile.prod       # Let's Encrypt automático, cabeceras de seguridad, bloqueo de rutas sensibles
│   │   └── services.d/          # Rutas opcionales para futuros microservicios HTTP (`import /etc/caddy/services.d/*.caddy`)
│   ├── zencart/
│   │   ├── Dockerfile           # Multi-stage: base -> dev / prod
│   │   ├── apache/              # VirtualHost endurecido (puerto 8080 non-root, AllowOverride, RemoteIP)
│   │   ├── php/                 # php.dev.ini y php.prod.ini (OPcache, cookies seguras, expose_php=Off)
│   │   ├── configure.prod.php   # Plantilla de configuración que lee la contraseña de BD desde `/run/secrets/`
│   │   └── entrypoint.sh        # Inicialización segura de directorios/permisos y arranque limpio de Apache
│   └── mariadb/
│       └── conf.d/              # Configuración MariaDB 11 (utf8mb4, local_infile=0, skip-name-resolve, SQL mode)
├── secrets/                     # Archivos locales de secretos (gitignored) montados vía Docker `secrets:`
│   ├── .gitkeep
│   └── README.md                # Instrucciones para generar secretos seguros con `openssl rand`
├── services/                    # Directorio modular para futuros microservicios (ej. services/manticore/)
│   └── README.md                # Guía y plantilla de integración con `include:` y redes `app`/`data`
└── zencart/                     # Clon Git independiente de NilEsteveSerra/zencart (ramas: master, production, development)
```

### 5.2 Topología de Red (Segmentación Zero-Trust)

```text
Internet / Localhost
        │ (80/443)
   ┌────▼─────┐
   │  Caddy   │  ← red `edge` (172.28.10.0/24) — único contenedor con puertos públicos
   └────┬─────┘
   ─────┼─────────────────────────────── red `app` (172.28.20.0/24, salida controlada para pasarelas/SMTP)
        │ (Caddy IP fija: 172.28.20.2)
        ├──► Zen Cart (Apache + PHP, puerto interno 8080, sin puertos al host)
        └──► [futuros microservicios HTTP]
   ─────┼─────────────────────────────── red `data` (172.28.30.0/24, `internal: true`, SIN salida a internet)
        ├──► MariaDB 11 LTS (solo en `data`; cero puertos públicos)
        └──► [futuro Manticore Search, Redis, colas internas]
```

- **Decisión clave de seguridad y funcionalidad:** `data` usa `internal: true` para que MariaDB (y futuros motores internos como Manticore) no puedan ser accedidos desde fuera ni iniciar conexiones salientes a internet. `app` permite tráfico saliente desde `zencart` porque una tienda en producción necesita llamar a pasarelas de pago (Stripe/PayPal), APIs de envío y SMTP externo; sin embargo, `zencart` nunca publica puertos al host en producción y su `TRUSTED_PROXIES` + Apache `RemoteIPInternalProxy` confían **únicamente** en la IP fija de Caddy (`172.28.20.2`), evitando falsificación de cabeceras `X-Forwarded-*` incluso desde otros contenedores en `app`.

### 5.3 Servicios y Endurecimiento

#### Caddy (`caddy:2-alpine`)
- Único servicio con puertos publicados (`80:80`, `443:443`, `443:443/udp` en prod).
- Endurecimiento: `cap_drop: [ALL]`, `cap_add: [NET_BIND_SERVICE]`, `security_opt: [no-new-privileges:true]`, `read_only: true` con volúmenes persistentes para `/data` y `/config`.
- **Dev (`Caddyfile.dev`):** HTTPS local automático con `tls internal` en `{$SITE_DOMAIN}` (por defecto `localhost`), reenvío a `zencart:8080`.
- **Prod (`Caddyfile.prod`):** Caddy actúa por defecto como borde directo a internet (`trusted_proxies` desactivado para impedir falsificación de `X-Forwarded-For`, con un bloque opcional comentado por si más adelante se coloca Cloudflare/CDN delante). Ofrece HTTPS automático con Let's Encrypt (`{$SITE_DOMAIN}` + `{$ACME_EMAIL}`), cabeceras de seguridad (`Strict-Transport-Security`, `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, eliminación de `Server` y `X-Powered-By`), bloqueo perimetral de dotfiles (`/.*`, excluyendo explícitamente `/.well-known/acme-challenge/*` para renovaciones ACME), `/zc_install*`, `*.sql`, `*.bak`, `*.log`, límite de tamaño de petición, gancho opcional de IP allowlist para `/{$ZC_ADMIN_DIR}/*`, e `import /etc/caddy/services.d/*.caddy` para futuros microservicios HTTP.

#### Zen Cart (`infra/zencart/Dockerfile` multi-stage)
- **Stage `base`** (`php:${PHP_VERSION:-8.4}-apache-bookworm`):
  - Extensiones PHP: `mysqli`, `pdo_mysql`, `zip`, `intl`, `gd` (jpeg/webp/freetype), `opcache` (+ built-ins `mbstring`, `fileinfo`, `curl`, `openssl`, `xml`, `json`, `zlib`).
  - Apache escucha en puerto no privilegiado `8080` ejecutándose como usuario no-root (`www-data`, UID 33 o usuario dedicado sin privilegios), con `ServerTokens Prod`, `ServerSignature Off`, `TraceEnable Off`, módulos `rewrite`, `headers`, `deflate`, `expires`, `remoteip`, `setenvif`, `autoindex` (con `Options -Indexes` bloqueando listados de directorio) y `authz_groupfile` activos, `status` desactivado, y `AllowOverride AuthConfig Limit Options Indexes FileInfo` para que los 17 `.htaccess` de Zen Cart operen al 100%.
  - `php.ini` base seguro: `expose_php = Off`, `session.auto_start = 0`, `session.cookie_httponly = 1`, `session.cookie_samesite = Lax`, `session.use_strict_mode = 1`, `allow_url_include = Off`.
- **Stage `dev`** (desde `base`):
  - Incluye Composer y Xdebug (desactivado por defecto con `XDEBUG_MODE=off`), `display_errors = On`, `opcache.validate_timestamps = 1`.
  - En `compose.dev.yaml` monta `./zencart:/var/www/html` para edición en vivo en la rama `development`, y añade `mailpit` (`axllent/mailpit`) en red `app` (UI ligada solo a `127.0.0.1:8025`) para capturar emails locales sin enviar correos reales.
- **Stage `prod`** (desde `base`):
  - Copia únicamente los archivos productivos de `./zencart` mediante `.dockerignore` estricto y limpieza en build: **excluye** `.git`, `zc_install`, `not_for_release`, `.github`, `.agents`, `.ai`, `.claude`, `docs`, `extras`, archivos de test/análisis (`phpunit.xml`, `phpstan*`, `infection.json5`, `composer.*`, `AGENTS.md`, `CLAUDE*.md`).
  - Renombra `admin/` en tiempo de build usando `ARG ZC_ADMIN_DIR` (validando en build que no sea vacío ni `admin`).
  - Incluye `infra/zencart/configure.prod.php` en `/var/www/html/includes/configure.php` con permisos de solo lectura (`0444`), que lee la contraseña de MariaDB desde `/run/secrets/db_app_password`, configura `HTTP_SERVER` con `https://${SITE_DOMAIN}` y fija `TRUSTED_PROXIES` a `['172.28.20.2']`.
  - Endurecimiento en ejecución (`compose.prod.yaml`): `read_only: true`, `cap_drop: [ALL]`, `security_opt: [no-new-privileges:true]`, `tmpfs` en `/tmp` y `/var/run/apache2`, y volúmenes nombrados persistentes únicamente para los directorios escribibles (`images`, `logs`, `cache`, `media`, `pub`, `download`, `html_includes`), con inicialización controlada en `entrypoint.sh` cuando el volumen `images` está vacío para no perder assets iniciales.
  - `php.prod.ini`: `display_errors = Off`, `log_errors = On`, `session.cookie_secure = 1`, OPcache optimizado (`validate_timestamps = 0`).

#### MariaDB 11 LTS (`mariadb:11.4`)
- Conectada exclusivamente a la red `data` (`internal: true`).
- Sin puertos publicados en `compose.yaml` ni `compose.prod.yaml`. En `compose.dev.yaml`, puerto opcional enlazado solo a `127.0.0.1:${DEV_DB_PORT:-3306}:3306` para inspección local segura.
- Credenciales exclusivamente mediante Docker `secrets:` (`MARIADB_ROOT_PASSWORD_FILE=/run/secrets/db_root_password`, `MARIADB_PASSWORD_FILE=/run/secrets/db_app_password`). Zen Cart conecta con el usuario dedicado de mínimo privilegio (`MARIADB_USER`), nunca `root`.
- Configuración endurecida (`infra/mariadb/conf.d/zencart.cnf`): `utf8mb4` por defecto, `local_infile = 0`, `skip-name-resolve`, ajuste de `sql_mode` compatible con Zen Cart 3.0.
- Volumen persistente `mariadb_data`, `cap_drop: [ALL]` + solo capabilities estrictas necesarias para MariaDB (`CHOWN`, `DAC_OVERRIDE`, `SETGID`, `SETUID`), `security_opt: [no-new-privileges:true]`, y healthcheck nativo `healthcheck.sh --connect --innodb_initialized`.

### 5.4 Flujo de Instalación y Operación (Dev vs Prod)
- **Desarrollo (`development`):**
  1. Generar secretos locales (`secrets/db_root_password.txt`, `secrets/db_app_password.txt`) y copiar `.env.example` a `.env`.
  2. Levantar con `make dev-up` (`docker compose -f compose.yaml -f compose.dev.yaml up -d --build`).
  3. Abrir `https://localhost/zc_install` para ejecutar el instalador web de Zen Cart contra host de BD `mariadb`, creando el esquema y `zencart/includes/configure.php` (ignorado por Git).
- **Producción (`production`):**
  1. `zc_install` nunca existe en la imagen ni se expone en internet.
  2. La base de datos de producción se inicializa mediante un volcado SQL verificado o un comando controlado one-off antes de abrir tráfico, nunca mediante el instalador web público.
  3. Se construye la imagen con `ZC_ADMIN_DIR=<ruta-privada>` desde la rama `production` de `zencart/` y se levanta con `make prod-up` (`docker compose -f compose.yaml -f compose.prod.yaml up -d --build`).

### 5.5 Extensibilidad para Microservicios (`services/`)
- `compose.yaml` documenta y habilita la incorporación de módulos independientes mediante `include:` (por ejemplo `services/manticore/compose.yaml`).
- Servicios internos como Manticore Search se conectan a `data` (para leer MariaDB) y a `app` (para que Zen Cart consulte a Manticore vía red interna sin exponer puertos al host).
- Futuros microservicios HTTP se conectan a `app` y añaden su bloque de rutas en `infra/caddy/services.d/*.caddy`.

## 6. Decisiones Tomadas por el Arquitecto (para revisión del usuario)

Las siguientes decisiones técnicas no fueron especificadas directamente y se proponen como valores por defecto razonables (modificables si lo prefieres):
- **PHP 8.4 por defecto** (`php:8.4-apache-bookworm`) parametrizado con `ARG PHP_VERSION=8.4` para máxima estabilidad de extensiones y Xdebug, permitiendo subir a `8.5` (recomendado por `systemChecks.yml`) cambiando una sola variable.
- **MariaDB 11.4 LTS** como versión concreta de la rama MariaDB 11.
- **`.gitignore` propio en `Narvin/`** (ignorando `zencart/`, `.env`, `secrets/*`) para que puedas versionar la plataforma Narvin en su propio repositorio si quieres, manteniendo `zencart/` aislado.
- **Mailpit en desarrollo** para interceptar correos sin riesgo de envíos reales.
- **Renombrado obligatorio de `admin/` en producción** mediante `ARG ZC_ADMIN_DIR` (bloqueando el build si queda como `admin`) más gancho opcional de IP allowlist en Caddy.
- **Puerto de MariaDB en desarrollo** expuesto solo en `127.0.0.1` (nunca `0.0.0.0`) y totalmente ausente en producción.
- **Red `app` con salida a internet** para pasarelas de pago/SMTP de Zen Cart, manteniendo `data` completamente aislada (`internal: true`).
- **Caddy como borde directo a internet por defecto:** `trusted_proxies` desactivado en `Caddyfile.prod` con Let's Encrypt automático estándar, dejando un bloque opcional documentado en `Caddyfile.prod` por si más adelante se coloca Cloudflare/CDN delante.

## 7. Qué Queda al Constructor (Plan de Implementación)

- Auditoría completada en `zencart/`: `disable_functions = exec,passthru,shell_exec,system,proc_open,popen,pcntl_exec,dl,show_source` es segura en `php.prod.ini` usando transporte SMTP (únicamente `admin/includes/functions/general.php` consulta `exec()` de forma opcional y `PHPMailer` usa `popen` solo para `sendmail` local). Si futuros plugins añadieran llamadas a sistema, deberán revisarse antes de desplegar.
- Definir exactamente las directivas de Apache VirtualHost, `RemoteIP`, healthchecks, límites de memoria/CPU recomendados y estrategia de inicialización del volumen `images` bajo `read_only: true`.
- Definir el procedimiento exacto de inicialización de esquema SQL para producción sin `zc_install` (ej. script CLI / volcado SQL desde `zencart/zc_install/sql/install/`).
- Escribir los targets concretos del `Makefile` y las pruebas de verificación de extremo a extremo (HTTPS, comprobación de `.htaccess` bloqueando `includes/` y `logs/`, verificación `non-root`, aislamiento de MariaDB, build de producción sin `zc_install` ni `.git`).
