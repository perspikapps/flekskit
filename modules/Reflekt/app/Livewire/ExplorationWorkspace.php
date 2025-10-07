<?php

namespace Modules\Reflekt\Livewire;

use Livewire\Component;
use Modules\Reflekt\Models\Task;
use Modules\Reflekt\Models\Session;
use Modules\Reflekt\Actions\CreateCandidateTask;
use Modules\Reflekt\Actions\MatchTasksAgainstRepository;
use Modules\Reflekt\Actions\SelectParentHierarchy;
use Modules\Reflekt\Actions\CommitHierarchy;
use Illuminate\Support\Facades\Auth;

/**
 * Exploration Workspace Component
 *
 * @package Modules\Reflekt\Livewire
 * @description Main interactive workspace for task exploration
 */
class ExplorationWorkspace extends Component
{
    public ?Session $session = null;
    public string $objective = '';
    public array $candidateTasks = [];
    public array $selectedTaskIds = [];
    public array $liveMatches = [];
    
    protected $listeners = ['taskExpanded' => 'handleTaskExpansion'];

    public function mount()
    {
        // Create or resume active session
        $this->session = Session::where('user_id', Auth::id())
            ->where('status', 'active')
            ->latest()
            ->first();
    }

    public function updatedObjective()
    {
        // Debounced live matching would go here
        // For now, basic implementation
        if (strlen($this->objective) > 3) {
            $matcher = new MatchTasksAgainstRepository();
            $results = $matcher->handle([
                'task_data' => ['title' => $this->objective],
                'max_matches' => 3,
            ]);
            $this->liveMatches = $results['matches'] ?? [];
        } else {
            $this->liveMatches = [];
        }
    }

    public function submitObjective()
    {
        $this->validate([
            'objective' => 'required|min:10',
        ]);

        // Create session if none exists
        if (!$this->session) {
            $this->session = Session::create([
                'session_identifier' => 'session_' . time() . '_' . Auth::id(),
                'root_objective' => $this->objective,
                'status' => 'active',
                'expires_at' => now()->addHours(24),
                'user_id' => Auth::id(),
            ]);
        }

        session()->flash('message', 'Objective submitted. Ready for task breakdown.');
    }

    public function toggleTaskSelection($taskId)
    {
        $selector = new SelectParentHierarchy();
        $hierarchy = $selector->handle(['task_id' => $taskId]);
        
        $hierarchyIds = $hierarchy->pluck('id')->toArray();
        
        // Toggle selection
        if (in_array($taskId, $this->selectedTaskIds)) {
            // Deselect: remove all tasks in this hierarchy
            $this->selectedTaskIds = array_diff($this->selectedTaskIds, $hierarchyIds);
        } else {
            // Select: add all tasks in hierarchy
            $this->selectedTaskIds = array_unique(array_merge($this->selectedTaskIds, $hierarchyIds));
        }
    }

    public function commitSelection()
    {
        if (empty($this->selectedTaskIds) || !$this->session) {
            session()->flash('error', 'No tasks selected or no active session.');
            return;
        }

        try {
            $committer = new CommitHierarchy();
            $result = $committer->handle([
                'task_ids' => $this->selectedTaskIds,
                'session_id' => $this->session->id,
            ]);

            session()->flash('message', "Successfully committed {$result['committed_tasks_count']} tasks!");
            
            // Reset selection
            $this->selectedTaskIds = [];
            $this->session->refresh();
            
        } catch (\Exception $e) {
            session()->flash('error', 'Failed to commit: ' . $e->getMessage());
        }
    }

    public function render()
    {
        return view('reflekt::livewire.exploration-workspace');
    }
}
