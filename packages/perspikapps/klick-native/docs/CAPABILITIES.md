# Device capabilities

`KlickNative::capabilities()` resolves one driver per capability from `config('klick-native.capabilities')`: `auto` takes the first candidate whose `isSupported()` is true, a driver name pins one. `klick-native:doctor` and the in-app diagnostics screen show which driver serves each capability and whether it is degraded.

| Capability | Native driver (NativePHP v4 core) | Outside the native runtime | Tests |
|---|---|---|---|
| Location | `NativeLocationProvider` — `Geolocation::watchPosition()->background()`: fixes buffered natively, surviving backgrounding, process death and reboot; `drainWatch` / `trimWatch` by cursor | `BrowserLocationProvider` — `navigator.geolocation` via the kit's bridge (pauses when the page is hidden) | `FakeLocationProvider::pushFixes()` |
| Secure store | `NativeSecureStore` — iOS Keychain / Android Keystore | `EncryptedFileSecureStore` (bundle key, degraded) | `ArraySecureStore` |
| Biometrics | `NativeBiometrics` — async prompt, result via `Biometric\Completed` | `NullBiometrics` (PIN only) | `FakeBiometrics` |
| Push token | `NativePushTokenProvider` — FCM / APNs token | `NullPushTokenProvider` (polling) | `FakePushTokenProvider` |
| Connectivity | `NativeConnectivity` — `Network::status()` | `HttpProbeConnectivity` (server ping) | `FakeConnectivity` |
| Device info | `NativeDeviceInfoProvider` | `BrowserDeviceInfoProvider` | `FakeDeviceInfoProvider` |
| Integrity | — | `NullDeviceIntegrity` (`unknown`) | — |

The installation id is a random UUID generated on first launch and kept in the secure store — never a hardware identifier.

## Location: drain → persist → trim

```php
$location = KlickNative::location();
$id = $location->activeStream() ?? $location->start(new LocationOptions(intervalMs: 5000, minDistanceMeters: 20));

$batch = $location->drain($id, $cursor);   // fixes recorded while PHP was not running
// ... enqueue them in the outbox (durable) ...
$location->trim($id, $batch->cursor);      // only once persisted
```

## Not covered yet

- **Motion sensors** (accelerometer / gyroscope streaming): NativePHP core only emits `ShakeDetected`. Harsh driving events are derived from GPS kinematics on the server.
- **Device attestation** (App Attest / Play Integrity): integrity is reported as `unknown`.

Both can be added as NativePHP plugins implementing the existing contracts, without changing callers.
