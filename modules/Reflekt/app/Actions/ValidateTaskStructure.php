<?php

namespace Modules\Reflekt\Actions;

/**
 * Validate Task Structure
 *
 * @package Modules\Reflekt\Actions
 * @description Validates that a task adheres to the actionable structure format
 */
class ValidateTaskStructure
{
    /**
     * List of infinite verbs (common action verbs).
     *
     * @var array
     */
    protected array $validVerbs = [
        'Implement', 'Design', 'Create', 'Build', 'Develop', 'Configure',
        'Deploy', 'Test', 'Validate', 'Document', 'Refactor', 'Optimize',
        'Integrate', 'Setup', 'Install', 'Migrate', 'Update', 'Fix',
        'Remove', 'Delete', 'Add', 'Modify', 'Enhance', 'Improve',
        'Analyze', 'Research', 'Plan', 'Define', 'Specify', 'Review',
    ];

    /**
     * Keywords that indicate sub-steps (should not be in context).
     *
     * @var array
     */
    protected array $prohibitedContextKeywords = [
        'first', 'then', 'next', 'step', 'after', 'finally',
        'subsequently', 'following', 'initially', 'proceed',
    ];

    /**
     * Execute the validation.
     *
     * @param array $taskData Task data to validate
     * @return array Validation result with 'valid' boolean and 'errors' array
     * @throws \Exception If validation data is malformed
     */
    public function handle(array $taskData): array
    {
        $errors = [];

        // Validate required fields
        if (empty($taskData['title'])) {
            $errors[] = 'Title is required';
        }

        if (empty($taskData['verb'])) {
            $errors[] = 'Verb is required';
        }

        if (empty($taskData['outcome'])) {
            $errors[] = 'Outcome is required';
        }

        if (empty($taskData['objective'])) {
            $errors[] = 'Objective is required';
        }

        if (empty($taskData['context'])) {
            $errors[] = 'Context is required';
        }

        // Validate verb format
        if (!empty($taskData['verb'])) {
            $verb = trim($taskData['verb']);
            
            // Check if verb is in valid list (case-insensitive)
            $validVerbsLower = array_map('strtolower', $this->validVerbs);
            if (!in_array(strtolower($verb), $validVerbsLower)) {
                $errors[] = "Verb '{$verb}' is not a recognized infinite verb form. Expected verbs like: Implement, Design, Create, etc.";
            }
        }

        // Validate title structure
        if (!empty($taskData['title']) && !empty($taskData['verb']) && !empty($taskData['outcome']) && !empty($taskData['objective'])) {
            // Check if title follows the pattern: [Verb] [Outcome] to [Objective]
            $expectedPattern = '/^' . preg_quote($taskData['verb'], '/') . '\s+.+\s+(to|for)\s+.+$/i';
            
            if (!preg_match($expectedPattern, $taskData['title'])) {
                $errors[] = 'Title must follow format: [Verb] [Outcome] to [Objective]';
            }
        }

        // Validate context length (should be 3-5 lines)
        if (!empty($taskData['context'])) {
            $lines = count(array_filter(explode("\n", trim($taskData['context'])), fn($line) => !empty(trim($line))));
            
            if ($lines < 3) {
                $errors[] = 'Context should contain at least 3 lines of explanation';
            } elseif ($lines > 5) {
                $errors[] = 'Context should not exceed 5 lines of explanation';
            }

            // Check for prohibited keywords
            $contextLower = strtolower($taskData['context']);
            foreach ($this->prohibitedContextKeywords as $keyword) {
                if (str_contains($contextLower, strtolower($keyword))) {
                    $errors[] = "Context contains prohibited sub-step language: '{$keyword}'. Context should not reference implementation steps.";
                    break;
                }
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Parse a title into its components.
     *
     * @param string $title The full task title
     * @return array|null Array with 'verb', 'outcome', 'objective' or null if parsing fails
     */
    public function parseTitle(string $title): ?array
    {
        // Try to match pattern: [Verb] [Outcome] to/for [Objective]
        $pattern = '/^(\w+)\s+(.+?)\s+(to|for)\s+(.+)$/i';
        
        if (preg_match($pattern, $title, $matches)) {
            return [
                'verb' => $matches[1],
                'outcome' => trim($matches[2]),
                'objective' => trim($matches[4]),
            ];
        }

        return null;
    }

    /**
     * Get list of valid verbs.
     *
     * @return array
     */
    public function getValidVerbs(): array
    {
        return $this->validVerbs;
    }
}
