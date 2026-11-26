SHELL := /usr/bin/env bash
.DEFAULT_GOAL := help

COMPOSE ?= $(shell if docker compose version >/dev/null 2>&1; then echo "docker compose"; elif command -v docker-compose >/dev/null 2>&1 && docker-compose version 2>/dev/null | grep -qE '(v2\.|version 2\.)'; then echo "docker-compose"; else echo "docker compose"; fi)

DEV_FILES := -f compose.yaml -f compose.dev.yaml
PROD_FILES := -f compose.yaml -f compose.prod.yaml

.PHONY: help init dev-up dev-down prod-build prod-up prod-down logs logs-dev logs-prod db-init-prod db-backup validate test

help:
	@echo "Narvin Docker Platform Targets:"
	@echo "  init          Initialize .env (if absent) and generate secrets/*.txt"
	@echo "  dev-up        Build and start development stack (with Mailpit, Adminer + Xdebug)"
	@echo "  dev-down      Stop development stack"
	@echo "  prod-build    Build hardened production image"
	@echo "  prod-up       Start hardened production stack"
	@echo "  prod-down     Stop production stack"
	@echo "  logs          Follow container logs (dev by default, prod when SITE_DOMAIN != localhost)"
	@echo "  logs-dev      Follow development container logs"
	@echo "  logs-prod     Follow production container logs"
	@echo "  db-init-prod  Import Zen Cart schema into running MariaDB (one-off)"
	@echo "  db-backup     Create gzipped MariaDB backup in backups/"
	@echo "  validate      Validate dev and prod Compose configurations"
	@echo "  test          Run repository test suite"

init:
	@if [ ! -f .env ]; then cp .env.example .env && echo "Created .env from .env.example"; else echo "Preserved existing .env"; fi
	./scripts/init-secrets.sh

dev-up:
	@test -f .env || { echo "Error: .env missing. Run 'make init' first." >&2; exit 1; }
	@test -f secrets/db_root_password.txt && test -f secrets/db_app_password.txt || { echo "Error: secrets/*.txt missing. Run 'make init' first." >&2; exit 1; }
	$(COMPOSE) $(DEV_FILES) up -d --build

dev-down:
	$(COMPOSE) $(DEV_FILES) down

prod-build:
	@test -f .env || { echo "Error: .env missing. Run 'make init' first." >&2; exit 1; }
	$(COMPOSE) $(PROD_FILES) build

prod-up:
	@test -f .env || { echo "Error: .env missing. Run 'make init' first." >&2; exit 1; }
	@test -f secrets/db_root_password.txt && test -f secrets/db_app_password.txt || { echo "Error: secrets/*.txt missing. Run 'make init' first." >&2; exit 1; }
	$(COMPOSE) $(PROD_FILES) up -d --build

prod-down:
	$(COMPOSE) $(PROD_FILES) down

logs:
	@if [ -f .env ] && grep -Eq '^[[:space:]]*SITE_DOMAIN[[:space:]]*=[[:space:]]*[^#[:space:]]+' .env && ! grep -Eq '^[[:space:]]*SITE_DOMAIN[[:space:]]*=[[:space:]]*localhost([[:space:]]*(#.*)?)?$$' .env; then \
		$(COMPOSE) $(PROD_FILES) logs -f --tail=100; \
	else \
		$(COMPOSE) $(DEV_FILES) logs -f --tail=100; \
	fi

logs-dev:
	$(COMPOSE) $(DEV_FILES) logs -f --tail=100

logs-prod:
	$(COMPOSE) $(PROD_FILES) logs -f --tail=100

db-init-prod:
	@test -f .env || { echo "Error: .env missing. Run 'make init' first." >&2; exit 1; }
	./scripts/db-init-prod.sh

db-backup:
	@test -f .env || { echo "Error: .env missing. Run 'make init' first." >&2; exit 1; }
	./scripts/db-backup.sh

validate:
	$(COMPOSE) $(DEV_FILES) config -q
	$(COMPOSE) $(PROD_FILES) config -q

test:
	@for t in tests/test_*.sh; do echo "==> Running $$t"; bash "$$t" || exit 1; done
