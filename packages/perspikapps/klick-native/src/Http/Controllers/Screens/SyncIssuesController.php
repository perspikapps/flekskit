<?php

namespace Perspikapps\KlickNative\Http\Controllers\Screens;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Perspikapps\KlickNative\Actions\DiscardDeadOutboxItem;
use Perspikapps\KlickNative\Actions\FlushOutbox;
use Perspikapps\KlickNative\Actions\RetryDeadOutboxItem;
use Perspikapps\KlickNative\Enums\OutboxStatus;
use Perspikapps\KlickNative\Models\OutboxItem;

/**
 * Unsent data: pending count, failed requests the user can retry or drop.
 */
class SyncIssuesController
{
    public function index(): View
    {
        return view('klick-native::screens.sync-issues', [
            'pending' => OutboxItem::query()->whereIn('status', [OutboxStatus::Pending, OutboxStatus::Sending])->count(),
            'dead' => OutboxItem::query()->where('status', OutboxStatus::Dead)->latest('id')->get(),
        ]);
    }

    public function flush(FlushOutbox $flush): RedirectResponse
    {
        $report = $flush->handle();

        return back()->with('klick-native.status', $report->offline
            ? __('No connection. Your data is kept on this phone.')
            : trans_choice(':count item sent.|:count items sent.', $report->sent));
    }

    public function retry(OutboxItem $item, RetryDeadOutboxItem $retry): RedirectResponse
    {
        $retry->handle($item);

        return back();
    }

    public function discard(OutboxItem $item, DiscardDeadOutboxItem $discard): RedirectResponse
    {
        $discard->handle($item);

        return back();
    }
}
