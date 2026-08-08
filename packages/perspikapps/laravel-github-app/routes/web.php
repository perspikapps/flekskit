<?php

use Illuminate\Support\Facades\Route;
use Perspikapps\LaravelGithubApp\Http\Controllers\GithubAppController;
use Perspikapps\LaravelGithubApp\Http\Controllers\WebhookController;

// Auth routes - require authenticated user
Route::middleware(config('github-app.routes.middleware', ['web', 'auth']))
    ->prefix(config('github-app.routes.prefix', 'github-app'))
    ->name(config('github-app.routes.name', 'github-app.'))
    ->group(function () {
        Route::get('authorize/{appId}', [GithubAppController::class, 'authorize'])->name('authorize');
        Route::get('callback', [GithubAppController::class, 'callback'])->name('callback');
        // GitHub App post-installation callback (setup URL)
        Route::get('register', [GithubAppController::class, 'register'])->name('register');
    });

// Webhook routes - no auth required, these are public endpoints for GitHub
Route::middleware(['api', 'throttle:github-webhooks']) // Use API middleware and apply rate limiting
    ->prefix(config('github-app.routes.prefix', 'github-app'))
    ->name(config('github-app.routes.name', 'github-app.'))
    ->group(function () {
        // Legacy webhook route (app-level)
        Route::post('webhook/{appId}', [WebhookController::class, 'handle'])->name('webhook');

        // New event webhook route (installation-level)
        Route::post('event', [WebhookController::class, 'dispatchEvent'])->name('event');
    });
