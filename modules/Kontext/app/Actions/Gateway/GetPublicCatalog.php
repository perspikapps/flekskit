<?php

namespace Modules\Kontext\Actions\Gateway;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Kontext\Models\McpServer;

/**
 * Public, active servers for the catalog, optionally filtered by a search term.
 */
class GetPublicCatalog
{
    /**
     * @return LengthAwarePaginator<int, McpServer>
     */
    public function handle(?string $search = null, int $perPage = 12): LengthAwarePaginator
    {
        return McpServer::query()
            ->publiclyListed()
            ->withCount(['tools' => fn ($query) => $query->where('is_enabled', true)])
            ->when($search, function ($query, string $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();
    }
}
