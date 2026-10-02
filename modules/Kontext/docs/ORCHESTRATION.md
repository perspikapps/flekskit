# Container orchestration

Container servers run an MCP server in a container managed by Kontext. The gateway (`/mcp/{slug}`) authenticates, rate-limits and meters each request, then proxies it (JSON or SSE) to the server's **current healthy deployment**. The client credential is replaced with a per-deployment upstream token.

```
MCP client ──► /mcp/{slug} ──► auth · rate limit · quota · log ──► container (kontext-bridge ──► stdio MCP server)
```

## Sources

| Source | What runs |
|---|---|
| npm | `npx -y {package}@{version} {args}` inside `kontext-runtime-node` |
| PyPI | `uvx {package}=={version} {args}` inside `kontext-runtime-python` |
| GitHub, `node` / `python` strategy | Repository copied into the runtime image and dependencies installed. The start **command** is run through the bridge. |
| GitHub, `dockerfile` strategy | The repository's own Dockerfile, with one of two transports:<br>• `stdio`: the image must contain `node` and the bridge.<br>• `http`: the image serves Streamable HTTP on `/mcp` itself and is only allowed on private networks. |

### How GitHub sources are fetched

- Both paths use a short-lived, read-only GitHub App installation token from `laravel-github-app`. It never ends up in an image layer.
- **Docker targets:** Kontext downloads the repository tarball itself and sends it to a Docker builder host as the build context, so the token never reaches the Docker daemon either.
- **Fly targets:** the build runs on Fly itself (see *GitHub builds on Fly* below), so no Docker builder host is needed.
- With **auto-deploy on release** enabled, every published, non-prerelease GitHub release deploys the release tag.

## The bridge (`docker/bridge`)

`kontext-bridge.mjs` exposes a stdio MCP server over Streamable HTTP on `:8080/mcp`.

- It spawns **one child process per MCP session** and relays messages both ways, so server notifications stream back over SSE.
- Every request needs `Authorization: Bearer $KONTEXT_UPSTREAM_TOKEN`. The token is removed from the child's environment.
- `GET /healthz` is unauthenticated.
- Idle sessions are reaped after 10 minutes. `KONTEXT_MAX_SESSIONS` (default 32) caps concurrent sessions.

Build and publish the images from `modules/Kontext/docker`:

```bash
docker build -f runtime-node/Dockerfile   -t ghcr.io/perspikapps/kontext-runtime-node:latest .
docker build -f runtime-python/Dockerfile -t ghcr.io/perspikapps/kontext-runtime-python:latest .
```

## Deployment lifecycle

```
pending → building → starting → healthy (current) ──► destroyed (when replaced)
                  ↘ failed (container removed; the previous deployment keeps serving)
```

1. **Create:** `CreateDeployment` picks a host (`SelectRuntimeHost`), snapshots the source, mints the upstream token and queues `RunDeploymentJob`.
2. **Build:** `BuildDeploymentImage`:
   - npm and PyPI sources use the stock runtime image.
   - GitHub sources are built on a builder host and pushed to the target's registry.
3. **Start:** `StartDeploymentContainer` injects:
   - the server's env vars
   - `KONTEXT_COMMAND`
   - `KONTEXT_UPSTREAM_TOKEN`
   - `PORT`
4. **Probe:** `ProbeDeploymentHealth` performs an MCP `initialize` handshake, with retries.
5. **Promote:** `PromoteDeployment` flips `is_current` and destroys the previous deployment (zero-downtime cut-over).
6. **Introspect:** `IntrospectUpstream` caches `tools/list`, `resources/list` and `prompts/list` for the catalog and the UI.

Other lifecycle operations:

- **Reconcile:** `ReconcileDeployments` runs every minute. It restarts containers that stopped serving, up to `kontext.runtime.max_restarts` times, then marks the deployment failed.
- **Rollback:** `RollbackDeployment` redeploys the image of an earlier deployment, with no rebuild.

## Runtime hosts (admin panel → Kontext → Runtime hosts)

### Docker

| Setting | Value |
|---|---|
| Endpoint | `unix:///var/run/docker.sock`, or `https://host:2376` with CA, client certificate and key (stored encrypted) |
| Network | Bridge network the containers join. It defaults to `kontext` and is created on demand. Kontext itself must be attached to it to reach containers by name. |
| Public host | Leave empty for a daemon next to Kontext: containers are then reached on the private network and publish no ports. For a remote daemon, set the address Kontext reaches it on: container ports are published on random host ports, and only bridge-protected images are allowed. |
| Builder | Mark at least one Docker host **Can build images**. |

**Recommendation:** do not mount the raw Docker socket into the app container. Put [`tecnativa/docker-socket-proxy`](https://github.com/Tecnativa/docker-socket-proxy) in front of it, with these sections enabled: `CONTAINERS`, `IMAGES`, `NETWORKS`, `BUILD`, `POST`. Point the endpoint at the proxy.

Containers run hardened:

- `CapDrop: ALL` and `no-new-privileges`
- a PID limit
- CPU and memory limits taken from the size preset
- a read-only root filesystem with tmpfs `/tmp` and `$HOME` (bridge images)
- `on-failure` restart policy

### Fly.io

Fly support is built on two local packages:

- [`laravel-flyio`](../../../packages/perspikapps/laravel-flyio): Fly accounts, the API client, `MachineConfig` and the BuildKit builder.
- [`filament-flyio`](../../../packages/perspikapps/filament-flyio): the Fly UI.

Kontext keeps only its `ContainerDriver` adapter (`Runtime/Fly/FlyMachinesDriver`) and its image-builder adapter (`Runtime/Fly/FlyBuildKitImageBuilder`).

**Accounts and runtime hosts.** Credentials live on a laravel-flyio `FlyAccount` (organisation + encrypted token). A `fly` runtime host only references it through `fly_account_id`. The observer `Observers/SyncRuntimeHostWithFlyAccount` keeps the two in step:

- Connecting a platform or team account creates its `fly` runtime host (capacity `KONTEXT_FLY_MAX_MACHINES`, default 20).
- Name, region, network and the active flag are mirrored onto the host.
- Deleting an account is refused while its host still runs deployments; otherwise the host is removed with it.

Who manages what:

| Audience | Where | What |
|---|---|---|
| Tenant owner | App panel → Fly.io → *Fly.io token* | Connect, update, test or remove the team's own Fly organisation. Nothing else. |
| Superadmin | Admin panel → Fly.io → *Accounts* | Every account, platform accounts, and the control panel: apps, machines, secrets, IPs, volumes and certificates |
| Superadmin | Admin panel → Kontext → *Runtime hosts* | Capacity and activation of each host. A `fly` host picks a platform account. |

**Placement.** The server's preferred host (platform or the team's own), then the team's own accounts (least loaded first), then platform hosts. Set `KONTEXT_ALLOW_PLATFORM_HOSTS=false` to require every team to bring its own account. Another team's account is never used.

How servers map onto Fly:

- **One app per server:** `kontext-{slug}`, created with its IP (public `shared_v4`, or Flycast `private_v6` for private accounts).
- **One Machine per deployment:** the previous machine is destroyed after the new one passes its health probe. The probe is pinned to the new machine with `fly-force-instance-id`.
- **Machine config:** built with `MachineConfig`. It uses autostop / autostart (scale-to-zero) or **Always on**, a `/healthz` check for bridge images, and request concurrency limits (`flyio.defaults.concurrency`).
- **Secrets:** env vars marked *secret* are Fly app secrets, synced on every deploy with removed keys unset. Plain env vars and the per-deployment `KONTEXT_UPSTREAM_TOKEN` go in the machine config.

**GitHub builds on Fly** use laravel-flyio's `BuildKitBuilder`, so no Docker builder host is needed:

1. A one-shot BuildKit machine in the server's app fetches the repository as a remote git context. The short-lived GitHub App token is passed as a BuildKit secret, so it never lands in a layer.
2. The machine builds the generated Dockerfile (`node` / `python`) or the repository's own (`dockerfile`), and pushes to `registry.fly.io/kontext-{slug}:{deployment}`.
3. Kontext streams the builder logs into the build log (with secrets redacted), then destroys the machine.

The builder image, size and timeout live in `config/flyio.php`.

## Registry

- Set `KONTEXT_REGISTRY_URL` (with `KONTEXT_REGISTRY_USERNAME` and `KONTEXT_REGISTRY_PASSWORD`) whenever images are built on a different Docker host than the one that runs them.
- Fly deployments always use the Fly registry.

## Operations checklist

- [ ] A queue worker processes `KONTEXT_RUNTIME_QUEUE`, and the scheduler is running.
- [ ] The runtime images are built and pushed, and their names are set in `KONTEXT_RUNTIME_*_IMAGE`.
- [ ] At least one active runtime host exists. **Test connection** succeeds.
- [ ] A Docker builder host exists if GitHub sources are used.
- [ ] Long SSE streams hold a PHP worker for their whole duration. Prefer Octane / FrankenPHP, or raise `KONTEXT_PROXY_TIMEOUT`, for chatty servers.
