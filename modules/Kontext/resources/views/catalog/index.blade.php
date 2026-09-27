@extends('kontext::layouts.public')

@section('content')
    <div class="mb-6 sm:mb-8">
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">MCP server catalog</h1>
        <p class="mt-2 text-gray-600 dark:text-gray-400">Hosted Model Context Protocol servers you can connect to Claude, Cursor, VS Code and any MCP client.</p>
    </div>

    <form method="GET" action="{{ route('kontext.catalog.index') }}" class="mb-6 flex flex-col gap-2 sm:flex-row" role="search">
        <label for="q" class="sr-only">Search servers</label>
        <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Search servers…"
               class="min-h-11 w-full rounded-lg border border-gray-300 bg-white px-4 text-base focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/30 dark:border-gray-700 dark:bg-gray-900">
        <button type="submit" class="min-h-11 rounded-lg bg-indigo-600 px-6 font-medium text-white hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">Search</button>
    </form>

    @if ($servers->isEmpty())
        <div class="rounded-xl border border-dashed border-gray-300 p-10 text-center text-gray-500 dark:border-gray-700">
            No public servers{{ $search ? ' match “'.$search.'”' : ' yet' }}.
        </div>
    @else
        <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($servers as $server)
                <li>
                    <a href="{{ route('kontext.catalog.show', $server) }}"
                       class="flex h-full min-h-11 flex-col rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition hover:border-indigo-400 hover:shadow focus:outline-none focus:ring-2 focus:ring-indigo-500/50 dark:border-gray-800 dark:bg-gray-900">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-semibold">{{ $server->name }}</h2>
                            <span class="shrink-0 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $server->runtime->value }}</span>
                        </div>
                        <p class="mt-2 line-clamp-3 flex-1 text-sm text-gray-600 dark:text-gray-400">{{ $server->description }}</p>
                        <p class="mt-4 text-xs text-gray-500">{{ trans_choice(':count tool|:count tools', $server->tools_count) }} · v{{ $server->version }}</p>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-8">{{ $servers->links() }}</div>
    @endif
@endsection
