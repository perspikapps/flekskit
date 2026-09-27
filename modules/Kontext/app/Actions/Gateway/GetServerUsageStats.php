<?php

namespace Modules\Kontext\Actions\Gateway;

use Illuminate\Support\Carbon;
use Modules\Kontext\Enums\RequestStatus;
use Modules\Kontext\Models\RequestLog;

/**
 * Usage metrics for a team (optionally a single server) over the last N days.
 */
class GetServerUsageStats
{
    /**
     * @return array{
     *     total: int,
     *     errors: int,
     *     error_rate: float,
     *     p95_ms: int,
     *     tool_calls: int,
     *     top_tool: string|null,
     *     daily: array<string, int>
     * }
     */
    public function handle(int $teamId, ?int $serverId = null, int $days = 14): array
    {
        $since = Carbon::today()->subDays($days - 1);

        $query = RequestLog::query()
            ->where('created_at', '>=', $since)
            ->whereHas('server', fn ($query) => $query->where('team_id', $teamId))
            ->when($serverId, fn ($query) => $query->where('server_id', $serverId));

        $total = (clone $query)->count();
        $errors = (clone $query)->where('status', '!=', RequestStatus::Success)->count();

        $durations = (clone $query)->orderBy('duration_ms')->pluck('duration_ms');
        $p95 = $durations->isEmpty() ? 0 : (int) $durations[(int) floor(0.95 * ($durations->count() - 1))];

        $topTool = (clone $query)->where('method', 'tools/call')
            ->selectRaw('target, count(*) as calls')
            ->groupBy('target')
            ->orderByDesc('calls')
            ->first();

        $perDay = (clone $query)
            ->selectRaw('DATE(created_at) as day, count(*) as requests')
            ->groupBy('day')
            ->pluck('requests', 'day');

        $daily = [];
        for ($date = $since->copy(); $date->lte(Carbon::today()); $date->addDay()) {
            $daily[$date->toDateString()] = (int) ($perDay[$date->toDateString()] ?? 0);
        }

        return [
            'total' => $total,
            'errors' => $errors,
            'error_rate' => $total > 0 ? round($errors / $total * 100, 1) : 0.0,
            'p95_ms' => $p95,
            'tool_calls' => (clone $query)->where('method', 'tools/call')->count(),
            'top_tool' => $topTool?->target,
            'daily' => $daily,
        ];
    }
}
