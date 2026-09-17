<?php

/**
 * GitKlue web routes.
 *
 * @description Mobile-first navigator: repository list, repository graph, commit
 *              detail and pricing. The Paddle webhook is public and verified by
 *              signature rather than by session.
 */

use Illuminate\Support\Facades\Route;
use Modules\GitKlue\Http\Controllers\CheckoutController;
use Modules\GitKlue\Http\Controllers\CommitController;
use Modules\GitKlue\Http\Controllers\PricingController;
use Modules\GitKlue\Http\Controllers\RepoController;
use Modules\GitKlue\Http\Controllers\WorkflowController;

Route::prefix('gitklue')->name('gitklue.')->group(function () {
    Route::get('pricing', PricingController::class)->name('pricing');

    Route::middleware('auth')->group(function () {
        Route::get('/', [RepoController::class, 'index'])->name('repos.index');
        Route::get('connect', [RepoController::class, 'connect'])->name('repos.connect');
        Route::post('connect', [RepoController::class, 'store'])->name('repos.store');

        Route::get('{owner}/{name}', [RepoController::class, 'show'])
            ->where(['owner' => '[A-Za-z0-9_.-]+', 'name' => '[A-Za-z0-9_.-]+'])
            ->name('repos.show');

        Route::get('{owner}/{name}/commit/{sha}', CommitController::class)
            ->where(['owner' => '[A-Za-z0-9_.-]+', 'name' => '[A-Za-z0-9_.-]+', 'sha' => '[0-9a-fA-F]{7,40}'])
            ->name('commits.show');

        Route::post('{owner}/{name}/workflows/{workflow}/dispatch', WorkflowController::class)
            ->where(['owner' => '[A-Za-z0-9_.-]+', 'name' => '[A-Za-z0-9_.-]+'])
            ->name('workflows.dispatch');

        Route::post('checkout', CheckoutController::class)->name('checkout');
    });
});
