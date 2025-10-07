<?php

namespace Modules\Reflekt\Actions;

use Modules\Reflekt\Models\Task;
use Modules\Reflekt\Models\Session;
use Illuminate\Support\Facades\Auth;

/**
 * Create Candidate Task
 *
 * @package Modules\Reflekt\Actions
 * @description Creates a new task with candidate status in the current session
 */
class CreateCandidateTask
{
    /**
     * Create a candidate task.
     *
     * @param array $parameters Task creation parameters
     * @return Task The created task
     * @throws \Exception If task creation fails
     */
    public function handle(array $parameters): Task
    {
        // Validate required parameters
        if (empty($parameters['session_id'])) {
            throw new \Exception('CreateCandidateTask.handle: session_id is required');
        }

        // Verify session exists and is active
        $session = Session::find($parameters['session_id']);
        if (!$session) {
            throw new \Exception('CreateCandidateTask.handle: session not found');
        }

        if (!$session->isActive()) {
            throw new \Exception('CreateCandidateTask.handle: session is not active');
        }

        // Validate task structure if provided
        if (isset($parameters['validate']) && $parameters['validate'] === true) {
            $validator = new ValidateTaskStructure();
            $validation = $validator->handle($parameters);
            
            if (!$validation['valid']) {
                throw new \Exception('CreateCandidateTask.handle: Task validation failed: ' . implode(', ', $validation['errors']));
            }
        }

        // Create the task
        $task = Task::create([
            'title' => $parameters['title'],
            'verb' => $parameters['verb'],
            'outcome' => $parameters['outcome'],
            'objective' => $parameters['objective'],
            'context' => $parameters['context'],
            'status' => Task::STATUS_CANDIDATE,
            'session_id' => $parameters['session_id'],
            'parent_task_id' => $parameters['parent_task_id'] ?? null,
            'matching_metadata' => $parameters['matching_metadata'] ?? null,
            'created_by' => Auth::id(),
        ]);

        return $task;
    }
}
