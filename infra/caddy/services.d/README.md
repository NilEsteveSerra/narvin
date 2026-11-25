# Caddy Service Route Snippets (`services.d/`)

Both `Caddyfile.dev` and `Caddyfile.prod` import `/etc/caddy/services.d/*.caddy` inside their site block. Add `.caddy` files here to expose additional HTTP microservices running on the internal `app` Docker network without modifying the base Caddyfiles.

## Example

Create `infra/caddy/services.d/api.caddy` to route `/api/*` to a companion container (e.g., `api-service:3000`) on the `app` network:

```caddyfile
handle /api/* {
	reverse_proxy api-service:3000
}
```

Or use `handle_path` if the upstream expects the `/api` prefix stripped:

```caddyfile
handle_path /api/* {
	reverse_proxy api-service:3000
}
```

Reload Caddy after adding or editing snippets:

```bash
docker compose exec caddy caddy reload --config /etc/caddy/Caddyfile
```
