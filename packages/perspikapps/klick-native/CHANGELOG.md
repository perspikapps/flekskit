# Changelog

## 1.0.0

- FleksKit mobile surface: `FLEKSKIT_SURFACE=server|mobile`, module `surfaces.mobile` declaration, `SurfaceRegistry`, `MapsSurfaceRoutes`, `NativeRoute` with web fallback.
- Device capabilities over NativePHP Mobile v4 core (background location buffer, Keychain/Keystore, biometrics, push token, network, device info) with browser and fake drivers.
- Server device identity: QR enrollment codes, team-member login with Fortify 2FA, rotating refresh tokens with reuse detection, HMAC request signatures, idempotency, version gate.
- Device runtime: signed `ApiClient`, offline outbox (per-stream FIFO, priority, backoff), ETag cache, PIN/biometric unlock, onboarding.
- Bundle pipeline: `klick-native:prepare` / `klick-native:build`, env allowlist, exclusion manifest; `klick-native:surfaces`, `klick-native:doctor`.
- Guard hiding NativePHP's `/_native/api/*` bridge endpoints outside the native runtime.
