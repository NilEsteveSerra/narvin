# Secrets Directory

This directory holds file-based secrets mounted into Docker containers via `/run/secrets/<name>`.

All `*.txt` and `*.pem` files in this directory are ignored by `.gitignore` and **must never be committed**.

## Required Secret Files

- `db_root_password.txt` — MariaDB root password
- `db_app_password.txt` — MariaDB application user password (`DB_USER`)

## Quick Setup (Recommended)

From the repository root, run:

```bash
./scripts/init-secrets.sh
```

This creates both files with 32 random bytes (base64-encoded, no trailing newline) and `0600` permissions. Existing secret files are preserved unless `--force` is passed:

```bash
./scripts/init-secrets.sh --force
```

You can also target a custom directory by setting `SECRETS_DIR`:

```bash
SECRETS_DIR=/tmp/my-secrets ./scripts/init-secrets.sh
```

## Manual Generation

If you prefer generating secrets manually (ensuring no trailing newline and `0600` mode):

```bash
umask 077
openssl rand -base64 32 | tr -d '\n' > secrets/db_root_password.txt
openssl rand -base64 32 | tr -d '\n' > secrets/db_app_password.txt
chmod 600 secrets/db_root_password.txt secrets/db_app_password.txt
```
