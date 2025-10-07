<?php

namespace Modules\Reflekt\Actions;

use Modules\Reflekt\Models\Task;
use Modules\Reflekt\Models\Synonym;
use Illuminate\Support\Collection;

/**
 * Match Tasks Against Repository
 *
 * @package Modules\Reflekt\Actions
 * @description Matches a task against existing repository tasks using semantic similarity and synonyms
 */
class MatchTasksAgainstRepository
{
    /**
     * Match a task against the repository.
     *
     * @param array $parameters Parameters including 'task_data' or 'task_id'
     * @return array Array of top matches with relevance scores
     * @throws \Exception If matching fails
     */
    public function handle(array $parameters): array
    {
        // Get task data
        if (isset($parameters['task_id'])) {
            $task = Task::find($parameters['task_id']);
            if (!$task) {
                throw new \Exception('MatchTasksAgainstRepository.handle: task not found');
            }
            $taskData = [
                'title' => $task->title,
                'verb' => $task->verb,
                'outcome' => $task->outcome,
                'objective' => $task->objective,
            ];
        } elseif (isset($parameters['task_data'])) {
            $taskData = $parameters['task_data'];
        } else {
            throw new \Exception('MatchTasksAgainstRepository.handle: task_id or task_data is required');
        }

        $maxMatches = $parameters['max_matches'] ?? 3;

        // Get all selected tasks from repository (exclude candidates)
        $repositoryTasks = Task::where('status', Task::STATUS_SELECTED)
            ->get();

        if ($repositoryTasks->isEmpty()) {
            return [
                'matches' => [],
                'method' => 'no_repository_tasks',
            ];
        }

        // Get synonym mappings
        $synonyms = Synonym::getAllActiveGrouped();

        // Calculate similarity scores
        $matches = [];
        foreach ($repositoryTasks as $repoTask) {
            $score = $this->calculateSimilarity($taskData, $repoTask, $synonyms);
            
            // Apply link convergence weighting
            $weightedScore = $repoTask->calculateRelevanceWeight($score);
            
            $matches[] = [
                'task' => $repoTask,
                'semantic_similarity' => $score,
                'weighted_relevance' => $weightedScore,
                'link_convergence_count' => $repoTask->link_convergence_count,
                'confidence' => $repoTask->getConvergenceConfidence(),
            ];
        }

        // Sort by weighted relevance (descending)
        usort($matches, function ($a, $b) {
            return $b['weighted_relevance'] <=> $a['weighted_relevance'];
        });

        // Return top N matches
        return [
            'matches' => array_slice($matches, 0, $maxMatches),
            'method' => 'basic_similarity_with_synonyms',
        ];
    }

    /**
     * Calculate similarity between task data and repository task.
     *
     * @param array $taskData The task to match
     * @param Task $repoTask The repository task to compare against
     * @param array $synonyms Synonym mappings
     * @return float Similarity score (0-1.0)
     */
    protected function calculateSimilarity(array $taskData, Task $repoTask, array $synonyms): float
    {
        $scores = [];

        // Verb similarity
        $scores[] = $this->compareWithSynonyms(
            $taskData['verb'] ?? '',
            $repoTask->verb,
            $synonyms['verbs'] ?? []
        );

        // Outcome similarity (using basic string similarity)
        $scores[] = $this->stringSimilarity(
            $taskData['outcome'] ?? '',
            $repoTask->outcome
        );

        // Objective similarity
        $scores[] = $this->stringSimilarity(
            $taskData['objective'] ?? '',
            $repoTask->objective
        );

        // Title similarity (overall match)
        $scores[] = $this->stringSimilarity(
            $taskData['title'] ?? '',
            $repoTask->title
        ) * 1.2; // Weight title match slightly higher

        // Average the scores
        return min(1.0, array_sum($scores) / count($scores));
    }

    /**
     * Compare terms with synonym support.
     *
     * @param string $term1
     * @param string $term2
     * @param array $synonymMappings
     * @return float Similarity score (0-1.0)
     */
    protected function compareWithSynonyms(string $term1, string $term2, array $synonymMappings): float
    {
        $term1Lower = strtolower(trim($term1));
        $term2Lower = strtolower(trim($term2));

        // Exact match
        if ($term1Lower === $term2Lower) {
            return 1.0;
        }

        // Check if terms are synonyms
        foreach ($synonymMappings as $term => $synonymGroup) {
            $termLower = strtolower($term);
            $synonymsLower = array_map(function($s) {
                return strtolower($s['synonym'] ?? $s);
            }, is_array($synonymGroup) ? $synonymGroup : [$synonymGroup]);

            if (($term1Lower === $termLower || in_array($term1Lower, $synonymsLower)) &&
                ($term2Lower === $termLower || in_array($term2Lower, $synonymsLower))) {
                return 0.9; // High score for synonym match
            }
        }

        // Fallback to string similarity
        return $this->stringSimilarity($term1, $term2);
    }

    /**
     * Calculate string similarity using Levenshtein distance.
     *
     * @param string $str1
     * @param string $str2
     * @return float Similarity score (0-1.0)
     */
    protected function stringSimilarity(string $str1, string $str2): float
    {
        if (empty($str1) || empty($str2)) {
            return 0.0;
        }

        $str1Lower = strtolower($str1);
        $str2Lower = strtolower($str2);

        // Check for substring match
        if (str_contains($str1Lower, $str2Lower) || str_contains($str2Lower, $str1Lower)) {
            return 0.7;
        }

        // Use similar_text for basic similarity
        similar_text($str1Lower, $str2Lower, $percent);
        
        return $percent / 100.0;
    }
}
