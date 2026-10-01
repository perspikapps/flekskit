# Security

## Device authentication

| Threat | Mitigation |
|---|---|
| Stolen bearer token | 24 h expiry; every write must also carry an HMAC-SHA256 signature made with the per-device secret held in the Keychain/Keystore (`kn.signed`). |
| Stolen phone | Local unlock (biometrics or PIN, 5 failures wipe the credentials), idle lock, remote revocation. |
| Leaked refresh token | Single-use refresh tokens; presenting a replaced one revokes the device (`RefreshReuse`). The revocation is committed outside the rotation transaction so it cannot be rolled back. A retry after a lost response is not reuse: the client keys refresh with `Idempotency-Key = sha256(refresh token)` and the server replays the same answer for 5 minutes (signed, bound to the device). Re-pairing starts a new token family. |
| Recovery code race | Second-factor verification is serialized per user and re-reads the user under the lock, so a one-time recovery code pairs one device only. |
| Replay | Timestamp window (±300 s), nonce cache, `Idempotency-Key` replay of the first response. |
| Token used from another device | `kn.binding`: the `X-KN-Device` header must match the device that owns the token. |
| Leaked enrollment code | Stored as HMAC only, single use (row lock), 24 h, revocable, rate limited, bound to a subject and abilities. |
| Account probing | Constant-time password check for unknown emails, identical errors, rate limits per email+IP. |
| Privilege confusion | Devices are their own Sanctum tokenable with explicit abilities; `Gate::before` only grants super-admin to `User`; the permission team is pinned from the device (`kn.team`). |
| Outdated app | `kn.version` answers 426 with the store link below `KLICK_NATIVE_MIN_APP_VERSION`. |
| Oversized payloads | `kn.body-limit` rejects before parsing. |
| MITM | TLS; optional SPKI pinning (`KLICK_NATIVE_API_PINS`, intermediates, keep a backup pin). |

## NativePHP bridge endpoints

NativePHP registers `POST /_native/api/events` and `POST /_native/api/call` in every application. `/_native/api/events` instantiates **any class named in the request body** and dispatches it, without authentication or CSRF — fine inside the app sandbox, an object-injection vector on a public server. `BlockNativeBridgeOutsideRuntime` (global middleware) answers 404 for `/_native/api/*` whenever the native runtime is not running.

## Modules on the phone

On the mobile surface the `SurfaceAwareActivator` (`config/modules.php`) disables every module that does not declare `surfaces.mobile`, so none of its providers, routes or listeners boot on a phone. Modules that do declare one must load routes through `MapsSurfaceRoutes`, which never loads `routes/web.php` or `routes/api.php` on a phone. Onboarding screens require a paired, unlocked app and are completed strictly in order.

## Bundle hygiene

- The bundle's `.env` is built from `klick-native.bundle.env_allowlist`, never copied; a fresh `APP_KEY` is generated per build; any key matching `env_deny_patterns` aborts the build. NativePHP's `cleanup_env_keys` receives the same patterns as a second layer.
- The staging directory is wiped before each copy, so it is refused when it is the repository, one of its parents, or any directory of it other than `storage/klick-native`.
- `.env*`, `auth.json`, keys, tooling, tests, docs, `app/Filament`, panel providers and every module without a mobile surface are excluded (`klick-native:prepare --dry-run` prints the list).
- The phone only holds public configuration (API URL, Pusher key) and its own credentials.

## Reporting

Report vulnerabilities privately to the maintainers rather than in public issues.
