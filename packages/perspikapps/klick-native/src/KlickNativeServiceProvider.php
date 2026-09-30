<?php

namespace Perspikapps\KlickNative;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Native\Mobile\Edge\Contracts\NativeRouteFallback;
use Native\Mobile\Events\Biometric\Completed;
use Perspikapps\KlickNative\Capabilities\CapabilityManager;
use Perspikapps\KlickNative\Client\DeviceCredentials;
use Perspikapps\KlickNative\Commands\BuildMobileAppCommand;
use Perspikapps\KlickNative\Commands\DoctorCommand;
use Perspikapps\KlickNative\Commands\PrepareMobileBundleCommand;
use Perspikapps\KlickNative\Commands\SurfacesCommand;
use Perspikapps\KlickNative\Http\Middleware\BlockNativeBridgeOutsideRuntime;
use Perspikapps\KlickNative\Http\Middleware\EnsureDeviceBinding;
use Perspikapps\KlickNative\Http\Middleware\EnsureDeviceUnlocked;
use Perspikapps\KlickNative\Http\Middleware\EnsureSupportedAppVersion;
use Perspikapps\KlickNative\Http\Middleware\IdempotentRequest;
use Perspikapps\KlickNative\Http\Middleware\LimitRequestBody;
use Perspikapps\KlickNative\Http\Middleware\SetLocaleFromDevice;
use Perspikapps\KlickNative\Http\Middleware\SetPermissionTeamFromDevice;
use Perspikapps\KlickNative\Http\Middleware\VerifyDeviceSignature;
use Perspikapps\KlickNative\Listeners\RecordBiometricResult;
use Perspikapps\KlickNative\Native\NativeScreenFallback;
use Perspikapps\KlickNative\Support\DeviceSession;
use Perspikapps\KlickNative\Surfaces\SurfaceDeclaration;
use Perspikapps\KlickNative\Surfaces\SurfaceRegistry;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class KlickNativeServiceProvider extends PackageServiceProvider
{
    /**
     * Route middleware aliases for module APIs and screens.
     *
     * @var array<string, class-string>
     */
    public const MIDDLEWARE = [
        'kn.binding' => EnsureDeviceBinding::class,
        'kn.signed' => VerifyDeviceSignature::class,
        'kn.team' => SetPermissionTeamFromDevice::class,
        'kn.version' => EnsureSupportedAppVersion::class,
        'kn.idempotent' => IdempotentRequest::class,
        'kn.body-limit' => LimitRequestBody::class,
        'kn.abilities' => CheckAbilities::class,
        'kn.ability' => CheckForAnyAbility::class,
        'klick-native.unlocked' => EnsureDeviceUnlocked::class,
        'klick-native.locale' => SetLocaleFromDevice::class,
    ];

    public function configurePackage(Package $package): void
    {
        $package
            ->name('klick-native')
            ->hasConfigFile()
            ->hasViews('klick-native')
            ->hasTranslations()
            ->hasCommands([
                SurfacesCommand::class,
                DoctorCommand::class,
                PrepareMobileBundleCommand::class,
                BuildMobileAppCommand::class,
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(CapabilityManager::class);
        $this->app->singleton(SurfaceRegistry::class);
        $this->app->singleton(KlickNative::class);
        $this->app->singleton(DeviceCredentials::class);
        $this->app->scoped(DeviceSession::class, fn ($app) => new DeviceSession($app->make('session.store')));
        $this->app->singleton(NativeRouteFallback::class, NativeScreenFallback::class);
    }

    public function packageBooted(): void
    {
        $router = $this->app->make(Router::class);

        foreach (self::MIDDLEWARE as $alias => $class) {
            $router->aliasMiddleware($alias, $class);
        }

        $this->app->make(Kernel::class)->prependMiddleware(BlockNativeBridgeOutsideRuntime::class);

        $this->registerRateLimiters();
        $this->registerBladeDirectives();

        Event::listen(Completed::class, RecordBiometricResult::class);

        if (Surface::isMobile()) {
            $this->bootMobileSurface();
        } else {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
            $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
        }
    }

    protected function bootMobileSurface(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations/mobile');
        $this->loadRoutesFrom(__DIR__.'/../routes/mobile.php');

        // Device-only tables of every module that declares a mobile surface.
        $this->app->booted(function () {
            $this->loadMigrationsFrom($this->app->make(SurfaceRegistry::class)->declarations()
                ->map(fn (SurfaceDeclaration $d) => $d->migrationsPath())
                ->filter()
                ->values()
                ->all());
        });
    }

    protected function registerRateLimiters(): void
    {
        RateLimiter::for('klick-native-enroll', fn (Request $request) => [
            Limit::perMinute(5)->by('enroll:'.$request->ip()),
            Limit::perHour(20)->by('enroll-hour:'.$request->ip()),
        ]);

        RateLimiter::for('klick-native-login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.Str::lower((string) $request->input('email', $request->input('challenge_id'))).'|'.$request->ip()),
            Limit::perMinute(20)->by('login-ip:'.$request->ip()),
        ]);

        RateLimiter::for('klick-native-refresh', fn (Request $request) => Limit::perMinute(10)->by('refresh:'.($request->header('X-KN-Device') ?: $request->ip())));
    }

    protected function registerBladeDirectives(): void
    {
        Blade::if('mobile', fn () => Surface::isMobile());
        Blade::if('server', fn () => Surface::isServer());
    }
}
