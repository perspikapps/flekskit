<?php

/**
 * BuildCommitGraph Action
 *
 * @description Turns an ordered commit list into the geometry the SVG graph
 *              renders: one node per commit placed on a row and a branch lane,
 *              plus one Bezier edge per parent link.
 *
 *              The algorithm is a single forward pass over commits in GitHub's
 *              order (newest first). Each commit takes the lane that was already
 *              reserved for it by a child, or the leftmost free lane. Its first
 *              parent continues the same lane, so a linear history stays in lane
 *              0; every additional parent opens a lane, which is what makes a
 *              merge visibly fork. Lanes are released when nothing is waiting on
 *              them, so lane indices stay small and the graph stays narrow -
 *              which is what makes it readable on a phone.
 *
 *              This Action is pure: no HTTP, no database, no tier checks.
 */

namespace Modules\GitKlue\Actions;

use Illuminate\Support\Collection;

class BuildCommitGraph
{
    /**
     * Build the graph geometry for a list of commits.
     *
     * @param  Collection<int, array<string, mixed>>|array<int, array<string, mixed>>  $commits
     *                                                                                           Commits newest-first, each with `sha` and `parents`
     * @return array{
     *     nodes: array<int, array<string, mixed>>,
     *     edges: array<int, array<string, mixed>>,
     *     lane_count: int,
     *     width: int,
     *     height: int
     * }
     */
    public function handle(Collection|array $commits): array
    {
        $commits = collect($commits)->values();

        $laneWidth = (int) config('gitklue.graph.lane_width', 22);
        $rowHeight = (int) config('gitklue.graph.row_height', 56);
        $laneTokens = (array) config('gitklue.graph.lane_tokens', []);
        $laneTokenCount = max(1, count($laneTokens));

        /** @var array<int, string|null> $laneTips sha each open lane is waiting for */
        $laneTips = [];
        $nodes = [];
        $rowOf = [];
        $laneOf = [];

        foreach ($commits as $row => $commit) {
            $sha = (string) ($commit['sha'] ?? '');

            if ($sha === '') {
                continue;
            }

            $lane = $this->laneWaitingFor($laneTips, $sha) ?? $this->allocateLane($laneTips);

            // Other lanes waiting on the same sha are merge branches converging
            // here; they end at this node and their slots become reusable.
            foreach ($laneTips as $index => $tip) {
                if ($tip === $sha) {
                    $laneTips[$index] = null;
                }
            }

            $rowOf[$sha] = $row;
            $laneOf[$sha] = $lane;

            $parents = array_values(array_filter((array) ($commit['parents'] ?? [])));

            foreach ($parents as $position => $parentSha) {
                if ($this->laneWaitingFor($laneTips, $parentSha) !== null) {
                    continue;
                }

                // The first parent keeps this commit's lane so mainline history
                // reads as one straight column; the rest branch off sideways.
                $target = $position === 0 ? $lane : $this->allocateLane($laneTips);
                $laneTips[$target] = $parentSha;
            }

            $nodes[] = array_merge($commit, [
                'sha' => $sha,
                'row' => $row,
                'lane' => $lane,
                'lane_token' => $laneTokens[$lane % $laneTokenCount] ?? null,
                'is_merge' => count($parents) > 1,
                'x' => $this->x($lane, $laneWidth),
                'y' => $this->y($row, $rowHeight),
            ]);
        }

        $laneCount = max(1, $this->laneCount($nodes));

        return [
            'nodes' => $nodes,
            'edges' => $this->edges($nodes, $rowOf, $laneOf, $laneWidth, $rowHeight, $laneTokens, $laneTokenCount),
            'lane_count' => $laneCount,
            'width' => $this->x($laneCount - 1, $laneWidth) + $laneWidth,
            'height' => max($rowHeight, count($nodes) * $rowHeight),
        ];
    }

    /**
     * Build one Bezier edge per commit-to-parent link that is on screen.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     * @param  array<string, int>  $rowOf
     * @param  array<string, int>  $laneOf
     * @param  array<int, string>  $laneTokens
     * @return array<int, array<string, mixed>>
     */
    private function edges(array $nodes, array $rowOf, array $laneOf, int $laneWidth, int $rowHeight, array $laneTokens, int $laneTokenCount): array
    {
        $edges = [];

        foreach ($nodes as $node) {
            foreach (array_values(array_filter((array) ($node['parents'] ?? []))) as $parentSha) {
                if (! isset($rowOf[$parentSha])) {
                    // Parent is outside the fetched window - the node keeps a
                    // "more history" marker instead of an edge to nowhere.
                    continue;
                }

                $fromX = (int) $node['x'];
                $fromY = (int) $node['y'];
                $toX = $this->x($laneOf[$parentSha], $laneWidth);
                $toY = $this->y($rowOf[$parentSha], $rowHeight);

                // Vertical control points keep the curve inside its two lanes,
                // so neighbouring branches never overlap on a narrow screen.
                $curve = intdiv($rowHeight, 2);

                $edges[] = [
                    'from' => $node['sha'],
                    'to' => $parentSha,
                    'lane' => (int) $node['lane'],
                    'lane_token' => $laneTokens[((int) $node['lane']) % $laneTokenCount] ?? null,
                    'path' => $fromX === $toX
                        ? sprintf('M %d %d L %d %d', $fromX, $fromY, $toX, $toY)
                        : sprintf(
                            'M %d %d C %d %d, %d %d, %d %d',
                            $fromX, $fromY,
                            $fromX, $fromY + $curve,
                            $toX, $toY - $curve,
                            $toX, $toY
                        ),
                ];
            }
        }

        return $edges;
    }

    /**
     * Find the lane already reserved for a sha, if any.
     *
     * @param  array<int, string|null>  $laneTips
     */
    private function laneWaitingFor(array $laneTips, string $sha): ?int
    {
        foreach ($laneTips as $index => $tip) {
            if ($tip === $sha) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Take the leftmost free lane, appending a new one when all are busy.
     *
     * @param  array<int, string|null>  $laneTips
     */
    private function allocateLane(array &$laneTips): int
    {
        foreach ($laneTips as $index => $tip) {
            if ($tip === null) {
                return $index;
            }
        }

        $laneTips[] = null;

        return array_key_last($laneTips);
    }

    /**
     * Widest lane index used, as a count.
     *
     * @param  array<int, array<string, mixed>>  $nodes
     */
    private function laneCount(array $nodes): int
    {
        $max = 0;

        foreach ($nodes as $node) {
            $max = max($max, (int) $node['lane']);
        }

        return $max + 1;
    }

    /**
     * Horizontal centre of a lane.
     */
    private function x(int $lane, int $laneWidth): int
    {
        return (int) (($lane + 0.5) * $laneWidth);
    }

    /**
     * Vertical centre of a row.
     */
    private function y(int $row, int $rowHeight): int
    {
        return (int) (($row + 0.5) * $rowHeight);
    }
}
