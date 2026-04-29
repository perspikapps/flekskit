<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Perspikapps\LaravelGithubApp\Http\Controllers\GithubAppController;
use Perspikapps\LaravelGithubApp\Http\Controllers\WebhookController;

// Auth routes - require authenticated user
Route::middleware(config('github-app.routes.middleware', ['web', 'auth']))
    ->prefix(config('github-app.routes.prefix', 'github'))
    ->name(config('github-app.routes.name', 'github-app.'))
    ->group(static function (): void {
        Route::get('authorize/{appId}', [GithubAppController::class, 'authorize'])->name('authorize');
        Route::get('callback', [GithubAppController::class, 'callback'])->name('callback');
    });

// Webhook routes - no auth required, these are public endpoints for GitHub
Route::middleware(['web'])
    ->prefix(config('github-app.routes.prefix', 'github'))
    ->name(config('github-app.routes.name', 'github-app.'))
    ->group(static function (): void {
        // Legacy webhook route (app-level)
        Route::post('webhook/{appId}', [WebhookController::class, 'handle'])->name('webhook');

        // New event webhook route (installation-level)
        Route::post('event', [WebhookController::class, 'handleEvent'])->name('event');
    });
