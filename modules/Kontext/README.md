# Kontext — MCP hosting for FleksKit

Kontext turns FleksKit into an MCP hosting platform. A team defines or deploys an MCP server and gets a stable, authenticated [Streamable HTTP](https://modelcontextprotocol.io/specification/2025-06-18/basic/transports) endpoint that Claude, Cursor, VS Code or any other MCP client can connect to:

```
https://your-app.test/mcp/{slug}
```

## Features

| Area | What you get |
|---|---|
| **Built-in servers** | Define tools, resources and prompts in Filament. Tools can return rendered text (`static`) or call an HTTP API (`http`), with `{{argument}}` templating, argument validation against the JSON Schema, and an SSRF guard. |
| **Container servers** | Run any npm or PyPI stdio MCP server, or build one from a GitHub repository. Kontext orchestrates containers on **Docker** hosts or **Fly.io Machines** (including Fly-native builds and each team's **own Fly.io account**), then health-checks, cuts over with zero downtime, reconciles and rolls back. See [docs/ORCHESTRATION.md](docs/ORCHESTRATION.md). |
| **One gateway** | Every server goes through `/mcp/{slug}`. Authentication, rate limits, quotas and metering are applied once, whichever runtime serves the server. |
| **Auth** | Per-server or team-wide API keys (`kx_…`, stored hashed), and an **OAuth 2.1** authorization server for MCP clients: RFC 8414/9728 discovery, RFC 7591 dynamic client registration, PKCE S256, RFC 8707 resource binding, refresh-token rotation and RFC 7009 revocation. |
| **Metering** | A request log per JSON-RPC message, per-minute rate limits, monthly quotas per key, and usage widgets (volume, error rate, p95 latency, top tool). |
| **Catalog** | A public, mobile-first catalog at `/kontext` with ready-to-paste snippets for Claude Code, Claude Desktop, Cursor, VS Code and cURL. |

## Where things are

| Surface | Location |
|---|---|
| Tenant UI | `app` panel → **MCP Hosting** cluster (servers, tools, API keys, deployments, request log), plus **Fly.io → Fly.io token** (from `filament-flyio`) |
| Operator UI | `admin` panel → **Kontext** group (runtime hosts, all servers, deployments, OAuth clients), plus the **Fly.io** control panel (from `filament-flyio`) |
| MCP endpoint | `POST / GET / DELETE /mcp/{slug}` |
| OAuth | `/.well-known/oauth-authorization-server`, `/.well-known/oauth-protected-resource/mcp/{slug}`, `/oauth/register`, `/oauth/token`, `/oauth/revoke`, `/kontext/oauth/authorize` |
| Catalog | `/kontext`, `/kontext/servers/{slug}` |

## Architecture

- **Business logic** lives in single-purpose Actions under `app/Actions`, split into three groups:
  - `Gateway/`: MCP protocol, auth, metering, catalog
  - `OAuth/`
  - `Runtime/`: orchestration
- **Infrastructure adapters** live in `app/Runtime`:
  - Docker Engine API client and driver
  - Fly Machines driver adapter (the Fly client, accounts and builder come from `laravel-flyio`)
  - a fake driver for tests and local development
- **Tables** are prefixed `kontext_`. Secrets are stored hashed (tokens) or encrypted (tool handler configs, env vars, host credentials).
- **Scheduled tasks** are registered by the service provider, so the app's scheduler must be running:
  - `kontext:reconcile-deployments` runs every minute
  - `kontext:prune-request-logs` runs daily
- **Dependencies:** no Composer or npm dependencies beyond what FleksKit already ships. The Docker bridge image has its own `package.json` and is built only in Docker.

## Configuration

Settings live in `config/kontext.php`. The main environment variables are:

| Variable | Default | Purpose |
|---|---|---|
| `KONTEXT_RATE_LIMIT` | `120` | Default requests per minute per credential |
| `KONTEXT_ALLOW_PRIVATE_NETWORK` | `false` | Let HTTP tools reach private addresses |
| `KONTEXT_LOG_RETENTION_DAYS` | `35` | Request-log retention (keep it ≥ 31 for monthly quotas) |
| `KONTEXT_RUNTIME_DRIVER` | `docker` | Default driver for new deployments (`docker`, `fly` or `fake`) |
| `KONTEXT_RUNTIME_QUEUE` | `default` | Queue used for deployment jobs |
| `KONTEXT_ALLOW_PLATFORM_HOSTS` | `true` | Let teams without their own Fly.io account use platform hosts |
| `KONTEXT_FLY_MAX_MACHINES` | `20` | Capacity of the runtime host created for each connected Fly.io account |
| `FLYIO_BUILDER_IMAGE` / `FLYIO_BUILD_TIMEOUT` | `moby/buildkit:v0.16.0` / `1200` | BuildKit image and timeout for GitHub builds on Fly (laravel-flyio) |
| `KONTEXT_RUNTIME_NODE_IMAGE` / `KONTEXT_RUNTIME_PYTHON_IMAGE` | `ghcr.io/perspikapps/kontext-runtime-*` | Runtime images |
| `KONTEXT_REGISTRY_URL` / `_USERNAME` / `_PASSWORD` | — | Registry that built images are pushed to |

## Tests

```bash
vendor/bin/pest modules/Kontext/tests
```
