#!/usr/bin/env bash
set -euo pipefail

if [[ "${APP_ENV:-}" == "production" ]]; then
  if [[ ! -r /run/secrets/db_app_password || ! -s /run/secrets/db_app_password ]]; then
    echo "FATAL: /run/secrets/db_app_password is missing, unreadable, or empty in production mode" >&2
    exit 1
  fi
fi

seed_volume_dir() {
  local src="$1"
  local dst="$2"

  if [[ -d "$src" && -d "$dst" ]]; then
    if [[ -z "$(find "$dst" -mindepth 1 -maxdepth 1 -print -quit 2>/dev/null)" ]]; then
      cp -r "${src}/." "${dst}/"
    elif [[ -f "${src}/.htaccess" && ! -e "${dst}/.htaccess" ]]; then
      cp "${src}/.htaccess" "${dst}/.htaccess"
    fi
  fi
}

seed_volume_dir "/opt/zencart-seed/images" "/var/www/html/images"
seed_volume_dir "/opt/zencart-seed/html_includes" "/var/www/html/includes/languages/english/html_includes"
seed_volume_dir "/opt/zencart-seed/logs" "/var/www/html/logs"
seed_volume_dir "/opt/zencart-seed/cache" "/var/www/html/cache"
seed_volume_dir "/opt/zencart-seed/media" "/var/www/html/media"
seed_volume_dir "/opt/zencart-seed/pub" "/var/www/html/pub"
seed_volume_dir "/opt/zencart-seed/download" "/var/www/html/download"

if [[ $# -gt 0 ]]; then
  exec "$@"
fi

exec apache2-foreground
