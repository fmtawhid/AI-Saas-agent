<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\File;

class ProjectsController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display all projects for this merchant
     */
    public function index()
    {
        $merchant = auth()->user()->merchant;
        $projects = $merchant->projects()->with('tasks')->paginate(10);

        return view('merchant.projects.index', compact('projects', 'merchant'));
    }

    /**
     * Show the form for creating a new project
     */
    public function create()
    {
        return view('merchant.projects.create');
    }

    /**
     * Store a newly created project
     */
    public function store(Request $request)
    {
        $this->authorize('create', Project::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'url' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'total_funding' => 'nullable|numeric|min:0',
            'investor' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,paused,completed,archived',
        ]);

        try {
            $merchant = auth()->user()->merchant;

            // Handle image upload
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                $projectsDir = public_path('storage/projects');
                if (!File::exists($projectsDir)) {
                    File::makeDirectory($projectsDir, 0755, true);
                }
                $file = $request->file('image');
                $file->move($projectsDir, $file->hashName());
                $validated['image'] = 'projects/' . $file->hashName();
            }

            $project = $merchant->projects()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'image' => $validated['image'] ?? null,
                'url' => $validated['url'] ?? null,
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'total_funding' => $validated['total_funding'] ?? 0,
                'investor' => $validated['investor'] ?? null,
                'status' => $validated['status'] ?? 'active',
                'created_by' => auth()->id(),
            ]);

            return redirect()
                ->route('merchant.projects.show', $project->id)
                ->with('success', "Project '{$project->title}' created successfully!");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to create project: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified project
     */
    public function show(Project $project)
    {
        $this->authorize('view', $project);

        $project->load('tasks');

        return view('merchant.projects.show', compact('project'));
    }

    /**
     * Show the form for editing the project
     */
    public function edit(Project $project)
    {
        $this->authorize('update', $project);

        return view('merchant.projects.edit', compact('project'));
    }

    /**
     * Update the specified project
     */
    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'url' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'total_funding' => 'nullable|numeric|min:0',
            'investor' => 'nullable|string|max:255',
            'status' => 'nullable|in:active,paused,completed,archived',
        ]);

        try {
            // Handle image upload
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                // Delete old image if exists
                if ($project->image && \Storage::disk('public')->exists($project->image)) {
                    \Storage::disk('public')->delete($project->image);
                }
                $projectsDir = public_path('storage/projects');
                if (!File::exists($projectsDir)) {
                    File::makeDirectory($projectsDir, 0755, true);
                }
                $file = $request->file('image');
                $file->move($projectsDir, $file->hashName());
                $validated['image'] = 'projects/' . $file->hashName();
            }

            $project->update($validated);

            return redirect()
                ->route('merchant.projects.show', $project->id)
                ->with('success', "Project '{$project->title}' updated successfully!");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to update project: ' . $e->getMessage());
        }
    }

    /**
     * Delete the specified project
     */
    public function destroy(Project $project)
    {
        $this->authorize('delete', $project);

        try {
            $projectTitle = $project->title;

            // Delete image if exists
            if ($project->image && \Storage::disk('public')->exists($project->image)) {
                \Storage::disk('public')->delete($project->image);
            }

            $project->delete();

            return redirect()
                ->route('merchant.projects.index')
                ->with('success', "Project '{$projectTitle}' deleted successfully!");
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete project: ' . $e->getMessage());
        }
    }
}


