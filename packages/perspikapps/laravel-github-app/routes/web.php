<?php

use Illuminate\Support\Facades\Route;
use Perspikapps\LaravelGithubApp\Filament\Actions\RegisterGitHubAppAction;
use Perspikapps\LaravelGithubApp\Http\Controllers\GitHubAppController;
use Perspikapps\LaravelGithubApp\Http\Controllers\WebhookController;

// Auth routes - require authenticated user
Route::middleware(config('github-app.routes.middleware', ['web', 'auth']))
    ->prefix(config('github-app.routes.prefix', 'github'))
    ->name(config('github-app.routes.name', 'github-app.'))
    ->group(function () {
        Route::get('authorize/{appId}', [GitHubAppController::class, 'authorize'])->name('authorize');
        Route::get('callback', [GitHubAppController::class, 'callback'])->name('callback');

        // Filament action route for GitHub App registration
        Route::get('register', RegisterGitHubAppAction::class)->name('register');
    });

// Webhook routes - no auth required, these are public endpoints for GitHub
Route::middleware(['web'])
    ->prefix(config('github-app.routes.prefix', 'github'))
    ->name(config('github-app.routes.name', 'github-app.'))
    ->group(function () {
        // Add the webhook route
        Route::post('webhook/{appId}', [WebhookController::class, 'handle'])->name('webhook');
    });
