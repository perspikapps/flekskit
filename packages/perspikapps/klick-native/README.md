# klick-native

Ship part of a FleksKit module to phones with [NativePHP Mobile v4](https://nativephp.com), while the rest stays on the server.

One codebase runs as two **surfaces**:

| | `server` (default) | `mobile` (`FLEKSKIT_SURFACE=mobile`) |
|---|---|---|
| Runs | web, APIs, Filament panels (hosting) | inside the NativePHP app on the phone |
| Modules | all enabled ones | only those declaring `surfaces.mobile` |
| Auth | Fortify / Jetstream / Filament | paired device (QR code or team-member login) |
| Data | MySQL | local SQLite: offline outbox + response cache |

The phone is a thin, offline-first client of the server API. No server secret or server `APP_KEY` is ever bundled.

## What the kit provides

- **Surface switch** — `Surface::isMobile()`, `@mobile`/`@server`, surface-aware `bootstrap/providers.php` (panels are not even registered on phones).
- **Module opt-in** — a `surfaces.mobile` block in `module.json` + a `MobileSurface` class (tabs, onboarding, abilities, capabilities). See [docs/MODULE_GUIDE.md](docs/MODULE_GUIDE.md).
- **Device capabilities** — `KlickNative::location()` (native background buffer: drain → persist → trim), `secureStore()`, `biometrics()`, `push()`, `connectivity()`, `deviceInfo()`; browser drivers for desktop emulation, fakes for tests (`KlickNative::fake()`). See [docs/CAPABILITIES.md](docs/CAPABILITIES.md).
- **Device identity (server)** — `/api/v1/native/*`: QR enrollment codes, team-member login with 2FA and team choice, 24 h access tokens, rotating 90-day refresh tokens with reuse detection, per-device HMAC request signatures, revocation, push tokens.
- **API middleware for modules** — `kn.binding`, `kn.signed`, `kn.team`, `kn.version`, `kn.idempotent`, `kn.body-limit`, `kn.abilities`/`kn.ability`.
- **Device runtime** — signed `ApiClient` with one transparent token refresh, ETag cache served stale offline, `EnqueueOutboxItem` / `FlushOutbox` (per-stream FIFO, priority for SOS, exponential backoff, dead-letter screen), PIN + biometric unlock with idle lock, onboarding steps.
- **App shell screens** (`/klick-native/*`) — enroll, PIN, unlock, onboarding, sync issues, diagnostics, tab bar.
- **Bundle pipeline** — `klick-native:prepare` stages a copy without touching the working tree (env allowlist, fresh per-build key, exclusion manifest), `klick-native:build android|ios` runs NativePHP on it.
- **Tooling** — `klick-native:surfaces`, `klick-native:doctor`; testing traits `InteractsWithMobileSurface`, `SignsDeviceRequests`; Filament helpers `IssueEnrollmentCodeAction`, `RevokeDeviceAction`, `NativeDeviceTable`.

## Quick start

```bash
# Server: nothing to do — migrations and /api/v1/native/* load on the server surface.

# Emulate the phone in a desktop browser against a local server on :8000
FLEKSKIT_SURFACE=mobile KLICK_NATIVE_API_URL=http://localhost:8000 DB_DATABASE=database/mobile.sqlite \
  php artisan migrate && php artisan serve --port=8001

# Check the setup
php artisan klick-native:surfaces
php artisan klick-native:doctor

# Stage and build the app
php artisan klick-native:prepare --api-url=https://fleet.example.com --app-id=com.example.fleet --app-version=1.0.0 --dry-run
php artisan klick-native:build android --api-url=https://fleet.example.com --app-id=com.example.fleet --app-version=1.0.0
```

## Documentation

- [docs/MODULE_GUIDE.md](docs/MODULE_GUIDE.md) — adding a mobile surface to a module.
- [docs/CAPABILITIES.md](docs/CAPABILITIES.md) — device capabilities, drivers and what NativePHP v4 core covers.
- [docs/SECURITY.md](docs/SECURITY.md) — threat model, device authentication, signatures, bundle hygiene.
