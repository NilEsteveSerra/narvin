# Extension Services (`services/`)

Optional add-on services (for example **Manticore Search**, Redis, or Mailpit) live in subdirectories under `services/` and plug into the platform using Docker Compose's `include:` directive without modifying core Zen Cart or infrastructure service definitions.

## Network Attachment Model

The base `compose.yaml` defines segmented networks:

- `edge`: External ingress for Caddy only.
- `app`: Bridge network with outbound egress (for Caddy <-> Zen Cart Apache/PHP and HTTP microservices; Zen Cart needs outbound egress for payment gateways and SMTP).
- `data`: `internal: true` (NO internet egress) for MariaDB 11.4 and internal services like Manticore Search.

Extension services should attach only to the networks they actually need (for instance, `data` for database indexing and `app` if reachable from Zen Cart Apache/PHP workers or Caddy), keeping them off `edge` so they are never exposed publicly.

## Example: Manticore Search (`services/manticore/compose.yaml`)

1. Create `services/manticore/compose.yaml`:

```yaml
services:
  manticore:
    image: manticoresearch/manticore:6.3.6
    restart: unless-stopped
    volumes:
      - manticore_data:/var/lib/manticore
    networks:
      - data
      - app
    cap_drop:
      - ALL
    security_opt:
      - no-new-privileges:true
    healthcheck:
      test: ["CMD", "mysql", "-h", "127.0.0.1", "-P", "9306", "-e", "SHOW STATUS;"]
      interval: 15s
      timeout: 5s
      retries: 5

volumes:
  manticore_data:
```

2. Include it from the root `compose.yaml` using `include:`:

```yaml
include:
  - path: services/manticore/compose.yaml
```

Docker Compose merges the included service definitions and shares the top-level `data` and `app` networks cleanly.
