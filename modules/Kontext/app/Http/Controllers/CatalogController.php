<?php

namespace Modules\Kontext\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Modules\Kontext\Actions\Gateway\BuildClientConfig;
use Modules\Kontext\Actions\Gateway\GetPublicCatalog;
use Modules\Kontext\Enums\Visibility;
use Modules\Kontext\Models\McpServer;

/**
 * Public catalog of hosted MCP servers.
 */
class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q')) ?: null;

        return view('kontext::catalog.index', [
            'servers' => (new GetPublicCatalog)->handle($search),
            'search' => $search,
        ]);
    }

    public function show(McpServer $server): View
    {
        abort_unless($server->is_active && $server->visibility === Visibility::Public, 404);

        return view('kontext::catalog.show', [
            'server' => $server,
            'tools' => $server->tools()->where('is_enabled', true)->orderBy('name')->get(),
            'prompts' => $server->prompts()->orderBy('name')->get(),
            'resources' => $server->resources()->orderBy('name')->get(),
            'snippets' => (new BuildClientConfig)->handle($server),
        ]);
    }
}
