@extends('kontext::layouts.public', ['title' => $server->name])

@section('content')
    <a href="{{ route('kontext.catalog.index') }}" class="mb-4 inline-flex min-h-11 items-center text-sm text-indigo-600 hover:underline dark:text-indigo-400">← All servers</a>

    <div class="mb-8">
        <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $server->name }}</h1>
        @if ($server->description)
            <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $server->description }}</p>
        @endif

        <div class="mt-4 flex flex-col gap-2 rounded-lg border border-gray-200 bg-white p-3 sm:flex-row sm:items-center dark:border-gray-800 dark:bg-gray-900">
            <code id="endpoint-url" class="flex-1 overflow-x-auto whitespace-nowrap text-sm">{{ $server->endpointUrl() }}</code>
            <button type="button" data-copy-target="endpoint-url"
                    class="min-h-11 rounded-lg border border-gray-300 px-4 text-sm font-medium hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-800">Copy URL</button>
        </div>
        <p class="mt-2 text-xs text-gray-500">Authentication: {{ str($server->auth_mode->name)->headline() }}</p>
    </div>

    <section class="mb-10" aria-labelledby="connect">
        <h2 id="connect" class="mb-3 text-lg font-semibold">Connect</h2>
        <div class="space-y-4">
            @foreach ($snippets as $key => $snippet)
                <div class="overflow-hidden rounded-xl border border-gray-200 dark:border-gray-800">
                    <div class="flex items-center justify-between gap-2 bg-gray-100 px-4 py-1 dark:bg-gray-900">
                        <span class="text-sm font-medium">{{ $snippet['label'] }}</span>
                        <button type="button" data-copy-target="snippet-{{ $key }}"
                                class="min-h-11 rounded-lg px-3 text-sm text-indigo-600 hover:bg-white dark:text-indigo-400 dark:hover:bg-gray-800">Copy</button>
                    </div>
                    <pre class="overflow-x-auto bg-gray-950 p-4 text-sm text-gray-100"><code id="snippet-{{ $key }}">{{ $snippet['snippet'] }}</code></pre>
                </div>
            @endforeach
        </div>
    </section>

    <section class="mb-10" aria-labelledby="tools">
        <h2 id="tools" class="mb-3 text-lg font-semibold">Tools <span class="text-sm font-normal text-gray-500">({{ $tools->count() }})</span></h2>
        @forelse ($tools as $tool)
            <details class="mb-2 rounded-lg border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <summary class="flex min-h-11 cursor-pointer items-center px-4 font-mono text-sm">{{ $tool->name }}</summary>
                <div class="border-t border-gray-200 px-4 py-3 text-sm dark:border-gray-800">
                    <p class="text-gray-600 dark:text-gray-400">{{ $tool->description }}</p>
                    @if ($tool->input_schema)
                        <pre class="mt-3 overflow-x-auto rounded bg-gray-100 p-3 text-xs dark:bg-gray-950">{{ json_encode($tool->input_schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    @endif
                </div>
            </details>
        @empty
            <p class="text-sm text-gray-500">No tools published yet.</p>
        @endforelse
    </section>

    @if ($prompts->isNotEmpty())
        <section class="mb-10" aria-labelledby="prompts">
            <h2 id="prompts" class="mb-3 text-lg font-semibold">Prompts</h2>
            <ul class="space-y-2">
                @foreach ($prompts as $prompt)
                    <li class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm dark:border-gray-800 dark:bg-gray-900">
                        <span class="font-mono">{{ $prompt->name }}</span>
                        <span class="text-gray-600 dark:text-gray-400">— {{ $prompt->description }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($resources->isNotEmpty())
        <section aria-labelledby="resources">
            <h2 id="resources" class="mb-3 text-lg font-semibold">Resources</h2>
            <ul class="space-y-2">
                @foreach ($resources as $resource)
                    <li class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm dark:border-gray-800 dark:bg-gray-900">
                        <span class="font-mono">{{ $resource->uri }}</span>
                        <span class="text-gray-600 dark:text-gray-400">— {{ $resource->name }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
@endsection
