<?php

declare(strict_types=1);

namespace Perspikapps\LaravelEnvRibbon\Middleware;

use Closure;
use Illuminate\Contracts\Container\Container;
use Perspikapps\LaravelEnvRibbon\EnvRibbon;
use Symfony\Component\HttpFoundation\Request;

class InjectEnvRibbon
{
    /**
     * The App container.
     */
    protected Container $container;

    /**
     * The EnvRibbon instance.
     */
    protected LaravelDebugbar $envribbon;

    /**
     * Create a new middleware instance.
     */
    public function __construct(Container $container, EnvRibbon $envribbon)
    {
        $this->container = $container;
        $this->envribbon = $envribbon;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, $guard = null): mixed
    {
        if (! $this->envribbon->isEnabled()) {
            return $next($request);
        }

        // Get Response
        $response = $next($request);

        // Modify the response to add the ribbon
        $this->envribbon->modifyResponse($request, $response);

        return $response;
    }
}
