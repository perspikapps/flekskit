@extends('gitklue::layouts.master', ['title' => 'Commit'])

@section('content')
    <a href="{{ route('gitklue.repos.show', [$owner, $name]) }}"
       class="inline-flex min-h-11 items-center gap-1 text-sm" style="color: var(--gitklue-primary);">
        &lsaquo; {{ $repo?->full_name ?? "{$owner}/{$name}" }}
    </a>

    @if ($commit)
        <article class="mt-2 rounded-2xl border p-4"
                 style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
            <h1 class="text-lg font-semibold break-words md:text-xl">{{ $commit['subject'] }}</h1>

            @if ($commit['body'] !== '')
                <pre class="mt-2 text-sm whitespace-pre-wrap" style="color: var(--gitklue-text-muted);">{{ $commit['body'] }}</pre>
            @endif

            <dl class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color: var(--gitklue-text-muted);">
                <div><dt class="inline">Author</dt>
                    <dd class="inline font-medium">{{ $commit['author_login'] ?? $commit['author_name'] }}</dd></div>
                <div><dt class="inline">Date</dt>
                    <dd class="inline font-medium">
                        {{ $commit['authored_at'] ? \Illuminate\Support\Carbon::parse($commit['authored_at'])->toDayDateTimeString() : '-' }}
                    </dd></div>
                <div><dt class="inline">SHA</dt>
                    <dd class="inline font-mono font-medium">{{ $commit['short_sha'] }}</dd></div>
            </dl>

            <p class="mt-3 text-xs">
                <span style="color: var(--gitklue-cyan);">+{{ $commit['stats']['additions'] }}</span>
                <span style="color: var(--gitklue-red);">-{{ $commit['stats']['deletions'] }}</span>
                across {{ count($commit['files']) }} {{ \Illuminate\Support\Str::plural('file', count($commit['files'])) }}
            </p>
        </article>

        <section class="mt-4">
            <h2 class="text-sm font-semibold uppercase" style="color: var(--gitklue-text-muted);">Changed files</h2>

            {{--
                Native <details> disclosure: the action sheet needs no JavaScript,
                stays keyboard accessible, and works before any bundle loads.
            --}}
            <ul class="mt-2 flex flex-col gap-2">
                @foreach ($commit['files'] as $file)
                    <li class="overflow-hidden rounded-2xl border"
                        style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
                        <details>
                            <summary class="flex min-h-11 cursor-pointer list-none items-center gap-3 p-3">
                                <span class="gitklue-status-{{ $file['status'] }} text-lg leading-none" aria-hidden="true">&bull;</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-medium">{{ $file['basename'] }}</span>
                                    <span class="block truncate text-xs" style="color: var(--gitklue-text-muted);">
                                        {{ $file['directory'] ?: '.' }} &middot; {{ $file['status'] }}
                                        &middot; <span style="color: var(--gitklue-cyan);">+{{ $file['additions'] }}</span>
                                        <span style="color: var(--gitklue-red);">-{{ $file['deletions'] }}</span>
                                    </span>
                                </span>
                                <span aria-hidden="true" style="color: var(--gitklue-text-muted);">&hellip;</span>
                            </summary>

                            <div class="flex flex-col gap-2 border-t p-3 md:flex-row"
                                 style="border-color: var(--gitklue-border);">
                                <a href="{{ $file['file_url'] }}" target="_blank" rel="noopener"
                                   class="flex min-h-11 flex-1 items-center justify-center rounded-xl font-semibold text-white"
                                   style="background-color: var(--gitklue-primary);">
                                    View file on GitHub
                                </a>
                                <a href="{{ $file['diff_url'] }}" target="_blank" rel="noopener"
                                   class="flex min-h-11 flex-1 items-center justify-center rounded-xl font-semibold"
                                   style="background-color: var(--gitklue-surface-accent); color: #08222f;">
                                    View diff on GitHub
                                </a>
                            </div>
                        </details>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="mt-6">
            <h2 class="text-sm font-semibold uppercase" style="color: var(--gitklue-text-muted);">
                Comments ({{ $comments->count() }})
            </h2>

            <ul class="mt-2 flex flex-col gap-2">
                @forelse ($comments as $comment)
                    <li class="rounded-2xl border p-3"
                        style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
                        <p class="text-xs" style="color: var(--gitklue-text-muted);">
                            <span class="font-semibold">{{ $comment['author_login'] }}</span>
                            @if ($comment['source'] === 'review') &middot; review comment @endif
                            @if ($comment['path']) &middot; <code>{{ $comment['path'] }}</code> @endif
                        </p>
                        <p class="mt-1 text-sm break-words whitespace-pre-wrap">{{ $comment['body'] }}</p>
                    </li>
                @empty
                    <li class="rounded-2xl border p-4 text-center text-sm"
                        style="border-color: var(--gitklue-border); color: var(--gitklue-text-muted);">
                        No comments on this commit.
                    </li>
                @endforelse
            </ul>
        </section>
    @endif
@endsection
