#!/usr/bin/env bash
# Initialize file-based Docker secrets for Narvin.
# Usage: ./scripts/init-secrets.sh [--force]
set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DEFAULT_SECRETS_DIR="$(cd "$SCRIPT_DIR/.." && pwd)/secrets"
TARGET_DIR="${SECRETS_DIR:-$DEFAULT_SECRETS_DIR}"

FORCE=false
for arg in "$@"; do
  case "$arg" in
    --force)
      FORCE=true
      ;;
    -h|--help)
      echo "Usage: $(basename "$0") [--force]"
      echo "Generates db_root_password.txt and db_app_password.txt in SECRETS_DIR (default: ./secrets)."
      exit 0
      ;;
    *)
      echo "Error: Unknown option '$arg'" >&2
      echo "Usage: $(basename "$0") [--force]" >&2
      exit 1
      ;;
  esac
done

umask 077
mkdir -p "$TARGET_DIR"

generate_secret() {
  local filename="$1"
  local filepath="$TARGET_DIR/$filename"

  if [[ -f "$filepath" && "$FORCE" != "true" ]]; then
    chmod 600 "$filepath"
    echo "Preserved existing secret: $filepath"
    return 0
  fi

  openssl rand -base64 32 | tr -d '\n' > "$filepath"
  chmod 600 "$filepath"
  echo "Generated secret: $filepath"
}

generate_secret "db_root_password.txt"
generate_secret "db_app_password.txt"
