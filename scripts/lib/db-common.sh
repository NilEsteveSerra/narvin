# Shared environment and Compose command helpers for Narvin DB scripts.

# Load KEY=VALUE entries from ENV_FILE without overwriting already-exported variables.
load_env_file() {
  local env_file="${1:-${ENV_FILE:-$ROOT_DIR/.env}}"
  [[ -f "$env_file" ]] || return 0

  while IFS= read -r line || [[ -n "$line" ]]; do
    line="${line#"${line%%[![:space:]]*}"}"
    [[ -z "$line" || "$line" == \#* ]] && continue
    [[ "$line" == export\ * ]] && line="${line#export }"
    if [[ "$line" =~ ^([A-Za-z_][A-Za-z0-9_]*)=(.*)$ ]]; then
      local key="${BASH_REMATCH[1]}"
      local val="${BASH_REMATCH[2]%$'\r'}"
      if [[ "$val" =~ ^\"(.*)\"$ || "$val" =~ ^\'(.*)\'$ ]]; then
        val="${BASH_REMATCH[1]}"
      fi
      [[ -n "${!key+x}" ]] || export "$key=$val"
    fi
  done < "$env_file"
}

# Populate COMPOSE_ARR from COMPOSE_CMD override or auto-detect Docker Compose v2.
resolve_compose_cmd() {
  if [[ -n "${COMPOSE_CMD:-}" ]]; then
    read -r -a COMPOSE_ARR <<< "$COMPOSE_CMD"
  elif command -v docker >/dev/null 2>&1 && docker compose version >/dev/null 2>&1; then
    COMPOSE_ARR=(docker compose -f compose.yaml -f compose.prod.yaml)
  elif command -v docker-compose >/dev/null 2>&1 && docker-compose version 2>/dev/null | grep -qE '(v2\.|version 2\.)'; then
    COMPOSE_ARR=(docker-compose -f compose.yaml -f compose.prod.yaml)
  else
    echo "Error: Neither 'docker compose' nor standalone 'docker-compose' v2 is available." >&2
    exit 1
  fi
}
