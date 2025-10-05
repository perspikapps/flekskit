<?php

namespace Modules\Skedulr\Actions;

use Carbon\Carbon;
use Modules\Skedulr\Models\Task;
use Modules\Skedulr\Models\TaskConstraint;

/**
 * Action for validating task constraints
 *
 * @package Modules\Skedulr\Actions
 * @description Validates that a task's schedule satisfies all its constraints
 */
class ValidateTaskConstraints
{
    /**
     * Validate task constraints.
     *
     * @param array $parameters Parameters containing task or task_id, and optional proposed dates
     * @return array Validation result with violations
     * @throws \Exception If required parameters are missing
     */
    public function handle(array $parameters = []): array
    {
        $task = $parameters['task'] ?? null;
        
        if (!$task && !isset($parameters['task_id'])) {
            throw new \Exception('ValidateTaskConstraints.handle: task or task_id is required');
        }

        if (!$task) {
            $task = Task::with('activeConstraints', 'activeConstraints.referenceTask')->findOrFail($parameters['task_id']);
        }

        // Use proposed dates if provided, otherwise use task's current dates
        $startDate = isset($parameters['start_date'])
            ? ($parameters['start_date'] instanceof Carbon ? $parameters['start_date'] : Carbon::parse($parameters['start_date']))
            : $task->start_date;

        $endDate = isset($parameters['end_date'])
            ? ($parameters['end_date'] instanceof Carbon ? $parameters['end_date'] : Carbon::parse($parameters['end_date']))
            : $task->end_date;

        $duration = isset($parameters['duration_minutes'])
            ? $parameters['duration_minutes']
            : $task->estimated_duration_minutes;

        $violations = [];

        // Validate each active constraint
        foreach ($task->activeConstraints as $constraint) {
            $violation = $this->validateConstraint($constraint, $startDate, $endDate, $duration);
            if ($violation) {
                $violations[] = $violation;
            }
        }

        return [
            'is_valid' => count($violations) === 0,
            'violations' => $violations,
            'task_id' => $task->id,
            'checked_dates' => [
                'start' => $startDate?->toDateTimeString(),
                'end' => $endDate?->toDateTimeString(),
                'duration_minutes' => $duration,
            ],
        ];
    }

    /**
     * Validate a single constraint.
     *
     * @param TaskConstraint $constraint Constraint to validate
     * @param Carbon|null $startDate Task start date
     * @param Carbon|null $endDate Task end date
     * @param int|null $duration Task duration in minutes
     * @return array|null Violation details or null if valid
     */
    protected function validateConstraint(
        TaskConstraint $constraint,
        ?Carbon $startDate,
        ?Carbon $endDate,
        ?int $duration
    ): ?array {
        switch ($constraint->constraint_type) {
            case TaskConstraint::TYPE_START_NOT_BEFORE:
                if ($startDate && $constraint->reference_date && $startDate->lt($constraint->reference_date)) {
                    return $this->createViolation(
                        $constraint,
                        "Task cannot start before {$constraint->reference_date->toDateTimeString()}"
                    );
                }
                break;

            case TaskConstraint::TYPE_START_NOT_AFTER:
                if ($startDate && $constraint->reference_date && $startDate->gt($constraint->reference_date)) {
                    return $this->createViolation(
                        $constraint,
                        "Task cannot start after {$constraint->reference_date->toDateTimeString()}"
                    );
                }
                break;

            case TaskConstraint::TYPE_END_NOT_BEFORE:
                if ($endDate && $constraint->reference_date && $endDate->lt($constraint->reference_date)) {
                    return $this->createViolation(
                        $constraint,
                        "Task cannot end before {$constraint->reference_date->toDateTimeString()}"
                    );
                }
                break;

            case TaskConstraint::TYPE_END_NOT_AFTER:
                if ($endDate && $constraint->reference_date && $endDate->gt($constraint->reference_date)) {
                    return $this->createViolation(
                        $constraint,
                        "Task cannot end after {$constraint->reference_date->toDateTimeString()}"
                    );
                }
                break;

            case TaskConstraint::TYPE_MUST_START_ON:
                if ($startDate && $constraint->reference_date && !$startDate->equalTo($constraint->reference_date)) {
                    return $this->createViolation(
                        $constraint,
                        "Task must start on {$constraint->reference_date->toDateTimeString()}"
                    );
                }
                break;

            case TaskConstraint::TYPE_MUST_FINISH_ON:
                if ($endDate && $constraint->reference_date && !$endDate->equalTo($constraint->reference_date)) {
                    return $this->createViolation(
                        $constraint,
                        "Task must finish on {$constraint->reference_date->toDateTimeString()}"
                    );
                }
                break;

            case TaskConstraint::TYPE_MIN_DURATION:
                if ($duration !== null && $constraint->reference_value && $duration < $constraint->reference_value) {
                    return $this->createViolation(
                        $constraint,
                        "Task duration must be at least {$constraint->reference_value} minutes"
                    );
                }
                break;

            case TaskConstraint::TYPE_MAX_DURATION:
                if ($duration !== null && $constraint->reference_value && $duration > $constraint->reference_value) {
                    return $this->createViolation(
                        $constraint,
                        "Task duration cannot exceed {$constraint->reference_value} minutes"
                    );
                }
                break;
        }

        return null;
    }

    /**
     * Create a violation array.
     *
     * @param TaskConstraint $constraint Violated constraint
     * @param string $message Violation message
     * @return array Violation details
     */
    protected function createViolation(TaskConstraint $constraint, string $message): array
    {
        return [
            'constraint_id' => $constraint->id,
            'constraint_type' => $constraint->constraint_type,
            'message' => $message,
            'notes' => $constraint->notes,
        ];
    }
}
