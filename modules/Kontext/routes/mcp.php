<?php

use Illuminate\Support\Facades\Route;
use Modules\Kontext\Http\Controllers\McpEndpointController;
use Modules\Kontext\Http\Controllers\OAuth\MetadataController;
use Modules\Kontext\Http\Controllers\OAuth\RegisterController;
use Modules\Kontext\Http\Controllers\OAuth\RevokeController;
use Modules\Kontext\Http\Controllers\OAuth\TokenController;

Route::post('/mcp/{server:slug}', [McpEndpointController::class, 'post'])->name('mcp');
Route::get('/mcp/{server:slug}', [McpEndpointController::class, 'get'])->name('mcp.stream');
Route::delete('/mcp/{server:slug}', [McpEndpointController::class, 'delete'])->name('mcp.session');

Route::get('/.well-known/oauth-protected-resource/mcp/{server:slug}', [MetadataController::class, 'protectedResource'])
    ->name('oauth.protected-resource');
Route::get('/.well-known/oauth-authorization-server', [MetadataController::class, 'authorizationServer'])
    ->name('oauth.metadata');

Route::post('/oauth/register', RegisterController::class)->name('oauth.register');
Route::post('/oauth/token', TokenController::class)->name('oauth.token');
Route::post('/oauth/revoke', RevokeController::class)->name('oauth.revoke');
