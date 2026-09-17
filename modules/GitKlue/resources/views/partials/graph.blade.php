{{--
    SVG commit graph.

    Geometry comes from BuildCommitGraph: each node carries its lane, row and
    pixel centre; each edge carries a ready-made Bezier path. Lane colours are
    CSS custom properties, so the palette lives in one stylesheet.

    The graph scrolls in both directions inside its own container, and every
    commit row is a 44px-tall tap target that opens the commit detail route.
--}}
<div class="gitklue-graph-scroll max-h-[70dvh] rounded-2xl border"
     data-gitklue-graph
     style="border-color: var(--gitklue-border); background-color: var(--gitklue-surface);">
    <div class="flex min-w-max">
        <svg class="gitklue-graph-svg"
             width="{{ $graph['width'] }}"
             height="{{ $graph['height'] }}"
             viewBox="0 0 {{ $graph['width'] }} {{ $graph['height'] }}"
             role="img"
             aria-label="Commit graph with {{ $graph['lane_count'] }} branch lanes">
            @foreach ($graph['edges'] as $edge)
                <path d="{{ $edge['path'] }}"
                      fill="none"
                      stroke-width="2"
                      stroke-linecap="round"
                      style="stroke: var({{ $edge['lane_token'] }});" />
            @endforeach

            @foreach ($graph['nodes'] as $node)
                <circle cx="{{ $node['x'] }}"
                        cy="{{ $node['y'] }}"
                        r="{{ config('gitklue.graph.node_radius', 7) }}"
                        stroke-width="{{ $node['is_merge'] ? 3 : 2 }}"
                        style="fill: var(--gitklue-surface); stroke: var({{ $node['lane_token'] }});" />
            @endforeach
        </svg>

        <ol class="min-w-0 flex-1">
            @foreach ($graph['nodes'] as $node)
                <li style="height: {{ config('gitklue.graph.row_height', 56) }}px;">
                    <a href="{{ route('gitklue.commits.show', [$owner, $name, $node['sha']]) }}"
                       class="flex h-full min-h-11 items-center gap-3 border-b pr-4 pl-2"
                       style="border-color: var(--gitklue-border);">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-medium">{{ $node['subject'] }}</span>
                            <span class="block truncate text-xs" style="color: var(--gitklue-text-muted);">
                                <code>{{ $node['short_sha'] }}</code>
                                &middot; {{ $node['author_login'] ?? $node['author_name'] }}
                                @if ($node['authored_at'])
                                    &middot; {{ \Illuminate\Support\Carbon::parse($node['authored_at'])->diffForHumans() }}
                                @endif
                            </span>
                        </span>

                        @if ($node['is_merge'])
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold uppercase"
                                  style="background-color: var(--gitklue-highlight); color: #2a1503;">merge</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ol>
    </div>
</div>
