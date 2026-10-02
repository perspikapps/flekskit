# Adding a mobile surface to a module

A module keeps a single codebase. Its **server** part (Filament resources, web and API routes) runs on the hosted app; its **mobile** part (screens a phone user needs) is bundled into the NativePHP app. Modules without a mobile surface are untouched and never shipped to phones.

## 1. Declare the surface in `module.json`

```json
"surfaces": {
  "mobile": {
    "class": "Modules\\Telematik\\Mobile\\TelematikMobileSurface",
    "routes": ["routes/mobile.php", "routes/driver.php"],
    "migrations": "database/migrations/mobile"
  }
}
```

## 2. Implement `MobileSurface`

```php
class TelematikMobileSurface extends AbstractMobileSurface
{
    public function id(): string { return 'telematik'; }
    public function homeRoute(): string { return 'telematik.mobile.drive'; }

    public function tabs(): array
    {
        return [
            NativeTab::native('drive', 'Drive', 'map', 'telematik.mobile.drive'),
            NativeTab::webview('trips', 'Trips', 'list-bullet', 'telematik.driver.trips.index'),
        ];
    }

    public function requiredCapabilities(): array { return [Capability::SecureStore, Capability::LocationForeground]; }
    public function optionalCapabilities(): array { return [Capability::LocationBackground, Capability::Biometrics]; }

    // Sanctum abilities of a device paired for this subject in this team ([] = no access).
    public function abilitiesFor(Authenticatable|Model $subject, ?Model $team): array
    {
        return $subject->hasTeamRole($team, 'driver') ? ['telematik:driver'] : [];
    }

    public function onboardingSteps(): array
    {
        return [new OnboardingStep('privacy', 'Your privacy', 'telematik::mobile.onboarding.privacy')];
    }
}
```

## 3. Load routes per surface

On a phone, modules without `surfaces.mobile` are not booted at all (`SurfaceAwareActivator`). A module with a mobile surface **must** map its routes with `MapsSurfaceRoutes`; a plain nwidart `RouteServiceProvider` would also expose its server routes on the phone.


```php
class RouteServiceProvider extends ServiceProvider
{
    use MapsSurfaceRoutes;

    protected string $name = 'Telematik';

    public function map(): void
    {
        $this->mapSurfaceRoutes();
    }
}
```

| file | server surface | mobile surface |
|---|---|---|
| `routes/api.php` | `api`, prefix `api` | – |
| `routes/web.php` | `web`, prefix `{module}` | – |
| `routes/driver.php` | `web, auth`, prefix `{module}/driver` | `web, klick-native.unlocked`, same prefix and names |
| `routes/mobile.php` | – | `web, klick-native.unlocked`, name `{module}.mobile.` |

Native screens are declared with their web equivalent, rendered in a browser (desktop emulation, tests, a shared link):

```php
NativeRoute::screen('/telematik/drive', DriveScreen::class, 'drive', web: 'telematik.driver.home');
```

## 4. Device-only tables

Put them in `database/migrations/mobile/`; they run only on the phone's SQLite.

## 5. Talk to the server

On the phone, never query server tables: read through `ApiClient::get()` (cached, served offline) and write through `EnqueueOutboxItem` (delivered in order, signed, idempotent). Bind a gateway per surface to share views between the web and the app:

```php
$this->app->bind(DriverDataGateway::class, fn () => Surface::isMobile() ? new RemoteGateway(...) : new LocalGateway(...));
```

## 6. Protect the module API

```php
Route::middleware(['auth:sanctum', 'kn.binding', 'kn.version', 'kn.team', 'kn.abilities:telematik:driver'])->group(function () {
    Route::get('sync', SyncController::class);
    Route::middleware(['kn.signed', 'kn.idempotent', 'kn.body-limit:256'])->post('positions/batch', PositionBatchController::class);
});
```

## 7. Test it

```php
uses(TestCase::class, InteractsWithMobileSurface::class, SignsDeviceRequests::class);

beforeEach(fn () => $this->bootMobileSurface());           // mobile routes + tables, fake capabilities
afterEach(fn () => $this->restoreServerSurface());

$this->deviceJson('POST', '/api/v1/telematik/trips', $credentials, $payload); // server side, signed like a phone
```

Run `php artisan klick-native:surfaces` to validate the declaration.
