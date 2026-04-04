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
     * Get all projects for this merchant (agent can only see merchant's projects)
     */
    public function getProjects(Agent $agent)
    {
        $this->authorize('view', $agent);
        
        // Agent can only access projects of its merchant
        $projects = $agent->merchant->projects()->get();

        return response()->json([
            'success' => true,
            'data' => $projects->map(fn($p) => [
                'id' => $p->id,
                'title' => $p->title,
                'description' => $p->description,
                'status' => $p->status,
                'created_at' => $p->created_at,
            ]),
        ]);
    }

    /**
     * Create a new project (for agent's merchant only)
     */
    public function createProject(Request $request, Agent $agent)
    {
        // Verify agent belongs to agent's merchant
        if (!$agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Agent has no associated merchant',
            ], 400);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|in:active,paused,completed,archived',
        ]);

        try {
            // Project is created for the agent's merchant only
            $project = $agent->merchant->projects()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'status' => $validated['status'] ?? 'active',
                'created_by' => auth()->id() ?? null,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Project '{$project->title}' created successfully!",
                'data' => [
                    'id' => $project->id,
                    'title' => $project->title,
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
     * Update a project (only agent's merchant projects)
     */
    public function updateProject(Request $request, Agent $agent, Project $project)
    {
        // Verify agent exists and has merchant
        if (!$agent || !$agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid agent or agent has no merchant',
            ], 400);
        }

        // Verify project belongs to agent's merchant
        if (!$project || $project->merchant_id !== $agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found or does not belong to this merchant',
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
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
                    'title' => $project->title,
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
     * Delete a project (only agent's merchant projects)
     */
    public function deleteProject(Agent $agent, Project $project)
    {
        // Verify agent exists and has merchant
        if (!$agent || !$agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid agent or agent has no merchant',
            ], 400);
        }

        // Verify project belongs to agent's merchant
        if (!$project || $project->merchant_id !== $agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found or does not belong to this merchant',
            ], 404);
        }

        try {
            $projectTitle = $project->title;
            $project->delete();

            return response()->json([
                'success' => true,
                'message' => "Project '{$projectTitle}' deleted successfully!",
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete project: ' . $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Get all tasks for a project (only agent's merchant projects)
     */
    public function getProjectTasks(Agent $agent, Project $project)
    {
        $this->authorize('view', $agent);

        // Verify project belongs to agent's merchant only
        if ($project->merchant_id !== $agent->merchant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized - Project not found'], 403);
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
     * Create a task for a project (only agent's merchant projects)
     */
    public function createTask(Request $request, Agent $agent, Project $project)
    {
        // Verify agent exists and has merchant
        if (!$agent || !$agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid agent or agent has no merchant',
            ], 400);
        }

        // Verify project belongs to agent's merchant
        if (!$project || $project->merchant_id !== $agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found or does not belong to this merchant',
            ], 404);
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
                'created_by' => auth()->id() ?? null,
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
     * Update a task (only agent's merchant projects)
     */
    public function updateTask(Request $request, Agent $agent, Project $project, Task $task)
    {
        // Verify agent exists and has merchant
        if (!$agent || !$agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid agent or agent has no merchant',
            ], 400);
        }

        // Verify project belongs to agent's merchant
        if (!$project || $project->merchant_id !== $agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found or does not belong to this merchant',
            ], 404);
        }

        // Verify task belongs to project
        if (!$task || $task->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found or does not belong to this project',
            ], 404);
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
     * Delete a task (only agent's merchant projects)
     */
    public function deleteTask(Agent $agent, Project $project, Task $task)
    {
        // Verify agent exists and has merchant
        if (!$agent || !$agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid agent or agent has no merchant',
            ], 400);
        }

        // Verify project belongs to agent's merchant
        if (!$project || $project->merchant_id !== $agent->merchant_id) {
            return response()->json([
                'success' => false,
                'message' => 'Project not found or does not belong to this merchant',
            ], 404);
        }

        // Verify task belongs to project
        if (!$task || $task->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Task not found or does not belong to this project',
            ], 404);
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
     * Get task summary (quick overview) - only for agent's merchant
     */
    public function getTasksSummary(Agent $agent)
    {
        $this->authorize('view', $agent);

        // Only get projects for the agent's merchant
        $projects = $agent->merchant->projects()->with('tasks')->get();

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
