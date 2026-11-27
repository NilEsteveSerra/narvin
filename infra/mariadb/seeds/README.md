# MariaDB Demo Seeds

## `demo-catalog.sql.gz`

Clean Zen Cart 3.0 catalog seed exported from `new_weboryx` (Spanish mapped to `language_id = 1`), using only standard Zen Cart 3.0 tables and columns — no credentials, sessions, customers, orders, or PII.

**Included tables & row counts:**
- `zen_categories` / `zen_categories_description`: 407 rows (`categories_name` widened to `varchar(128)`)
- `zen_manufacturers` / `zen_manufacturers_info`: 2,880 rows (`manufacturers_name` widened to `varchar(128)`)
- `zen_products` / `zen_products_description`: 28,093 rows
- `zen_products_to_categories`: 28,115 rows
- `zen_meta_tags_categories_description`: 96 rows
- `zen_meta_tags_products_description`: 7 rows

## Load into a running dev stack

> **Warning:** Importing this seed truncates and replaces existing catalog tables (`zen_categories*`, `zen_manufacturers*`, `zen_products*`, `zen_meta_tags_*`, `zen_products_additional_images`, `zen_count_product_views`). Assumes `DB_PREFIX=zen_` (the default).

```bash
gunzip -c infra/mariadb/seeds/demo-catalog.sql.gz | \
  docker compose -f compose.yaml -f compose.dev.yaml exec -T mariadb \
  sh -c 'MYSQL_PWD="$(cat /run/secrets/db_app_password)" exec mariadb -u "$1" --default-character-set=utf8mb4 "$2"' _ "${DB_USER:-zencart}" "${DB_NAME:-zencart}"
```
