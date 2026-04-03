<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AgentActionController extends Controller
{
    use AuthorizesRequests;

    /**
     * Get all projects for this merchant
     */
    public function getProjects(Agent $agent)
    {
        $this->authorize('view', $agent);
        
        $merchant = auth()->user()->merchant;
        $projects = $merchant->projects()->get();

        return response()->json([
            'success' => true,
            'data' => $projects->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'description' => $p->description,
                'status' => $p->status,
                'created_at' => $p->created_at,
            ]),
        ]);
    }

    /**
     * Create a new project
     */
    public function createProject(Request $request, Agent $agent)
    {
        $this->authorize('update', $agent);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,paused,completed,archived',
        ]);

        try {
            $merchant = auth()->user()->merchant;
            
            $project = $merchant->projects()->create([
                'name' => $validated['name'],
                'description' => $validated['description'] ?? '',
                'status' => $validated['status'] ?? 'active',
                'created_by' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Project '{$project->name}' created successfully!",
                'data' => [
                    'id' => $project->id,
                    'name' => $project->name,
                    'status' => $project->status,
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create project: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update a project
     */
    public function updateProject(Request $request, Agent $agent, Project $project)
    {
        $this->authorize('update', $agent);

        // Verify project belongs to merchant
        if ($project->merchant_id !== auth()->user()->merchant->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,paused,completed,archived',
        ]);

        try {
            $project->update($validated);

            return response()->json([
                'success' => true,
                'message' => "Project updated successfully!",
                'data' => [
                    'id' => $project->id,
                    'name' => $project->name,
                    'status' => $project->status,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update project: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Delete a project
     */
    public function deleteProject(Agent $agent, Project $project)
    {
        $this->authorize('update', $agent);

        if ($project->merchant_id !== auth()->user()->merchant->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $projectName = $project->name;
            $project->delete();

            return response()->json([
                'success' => true,
                'message' => "Project '{$projectName}' deleted successfully!",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete project: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get all tasks for a project
     */
    public function getProjectTasks(Agent $agent, Project $project)
    {
        $this->authorize('view', $agent);

        if ($project->merchant_id !== auth()->user()->merchant->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $tasks = $project->tasks()->get();

        return response()->json([
            'success' => true,
            'data' => $tasks->map(fn($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'description' => $t->description,
                'status' => $t->status,
                'priority' => $t->priority,
                'assigned_to' => $t->assigned_to,
                'due_date' => $t->due_date,
            ]),
        ]);
    }

    /**
     * Create a task for a project
     */
    public function createTask(Request $request, Agent $agent, Project $project)
    {
        $this->authorize('update', $agent);

        if ($project->merchant_id !== auth()->user()->merchant->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:open,in_progress,completed,on_hold',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'due_date' => 'nullable|date',
        ]);

        try {
            $task = $project->tasks()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'status' => $validated['status'] ?? 'open',
                'priority' => $validated['priority'] ?? 'medium',
                'due_date' => $validated['due_date'] ?? null,
                'created_by' => auth()->id(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Task '{$task->title}' created successfully!",
                'data' => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $task->status,
                ]
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create task: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Update a task
     */
    public function updateTask(Request $request, Agent $agent, Project $project, Task $task)
    {
        $this->authorize('update', $agent);

        if ($project->merchant_id !== auth()->user()->merchant->id || $task->project_id !== $project->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:open,in_progress,completed,on_hold',
            'priority' => 'nullable|in:low,medium,high,urgent',
            'due_date' => 'nullable|date',
        ]);

        try {
            $task->update($validated);

            return response()->json([
                'success' => true,
                'message' => "Task updated successfully!",
                'data' => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'status' => $task->status,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update task: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Delete a task
     */
    public function deleteTask(Agent $agent, Project $project, Task $task)
    {
        $this->authorize('update', $agent);

        if ($project->merchant_id !== auth()->user()->merchant->id || $task->project_id !== $project->id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        try {
            $taskTitle = $task->title;
            $task->delete();

            return response()->json([
                'success' => true,
                'message' => "Task '{$taskTitle}' deleted successfully!",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete task: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get task summary (quick overview)
     */
    public function getTasksSummary(Agent $agent)
    {
        $this->authorize('view', $agent);

        $merchant = auth()->user()->merchant;
        $projects = $merchant->projects()->with('tasks')->get();

        $summary = [
            'total_projects' => $projects->count(),
            'active_projects' => $projects->where('status', 'active')->count(),
            'total_tasks' => $projects->sum(fn($p) => $p->tasks->count()),
            'completed_tasks' => $projects->sum(fn($p) => $p->tasks->where('status', 'completed')->count()),
            'pending_tasks' => $projects->sum(fn($p) => $p->tasks->whereIn('status', ['open', 'in_progress'])->count()),
        ];

        return response()->json([
            'success' => true,
            'data' => $summary,
        ]);
    }
}
