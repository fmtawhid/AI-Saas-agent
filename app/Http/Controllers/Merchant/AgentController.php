<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentKnowledge;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;

class AgentController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display a listing of agents
     */
    public function index()
    {
        $merchant = auth()->user()->merchant;

        $agents = $merchant->agents()
            ->with('subAgents', 'knowledge')
            ->orderByRaw('ISNULL(parent_id), parent_id, priority')
            ->paginate(15);

        return view('merchant.agents.index', compact('agents', 'merchant'));
    }

    /**
     * Show the form for creating a new agent
     */
    public function create()
    {
        $merchant = auth()->user()->merchant;
        $parentAgents = $merchant->bossAgents()->get(); // For selecting parent
        $availableRoles = ['CEO', 'CMO', 'CFO', 'CTO', 'HR', 'CUSTOM'];
        $availableTools = ['facebook', 'whatsapp', 'google_calendar', 'email', 'twitter', 'linkedin', 'instagram'];

        return view('merchant.agents.create', compact('merchant', 'parentAgents', 'availableRoles', 'availableTools'));
    }

    /**
     * Store a newly created agent
     */
    public function store(Request $request)
    {
        $merchant = auth()->user()->merchant;

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|in:CEO,CMO,CFO,CTO,HR,CUSTOM',
            'system_prompt' => 'required|string|min:10',
            'parent_id' => 'nullable|exists:agents,id',
            'model_name' => 'nullable|string',
            'enabled_tools' => 'nullable|array',
            'enabled_tools.*' => 'string',
            'description' => 'nullable|string',
            'avatar_url' => 'nullable|url',
        ]);

        try {
            $agent = $merchant->agents()->create([
                'name' => $validated['name'],
                'role' => $validated['role'],
                'system_prompt' => $validated['system_prompt'],
                'parent_id' => $validated['parent_id'] ?? null,
                'model_name' => $validated['model_name'] ?? 'qwen/qwen3.6-plus:free',
                'enabled_tools' => $validated['enabled_tools'] ?? [],
                'description' => $validated['description'] ?? null,
                'avatar_url' => $validated['avatar_url'] ?? null,
                'is_active' => true,
                'settings' => [
                    'temperature' => 0.7,
                    'max_tokens' => 1024,
                ],
            ]);

            return redirect()
                ->route('merchant.agents.show', $agent->id)
                ->with('success', "Agent '{$agent->name}' created successfully!");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to create agent: ' . $e->getMessage());
        }
    }

    /**
     * Display the specified agent with details
     */
    public function show(Agent $agent)
    {
        $this->authorize('view', $agent);

        $agent->load('subAgents', 'knowledge', 'chats');
        // Fetch more chats for better history display
        $recentChats = $agent->chats()
            ->orderBy('session_id')
            ->orderBy('created_at')
            ->latest('created_at')
            ->limit(100)
            ->get();

        return view('merchant.agents.show', compact('agent', 'recentChats'));
    }

    /**
     * Show the form for editing the specified agent
     */
    public function edit(Agent $agent)
    {
        $this->authorize('update', $agent);

        $merchant = auth()->user()->merchant;
        $parentAgents = $merchant->bossAgents()->where('id', '!=', $agent->id)->get();
        $availableRoles = ['CEO', 'CMO', 'CFO', 'CTO', 'HR', 'CUSTOM'];
        $availableTools = ['facebook', 'whatsapp', 'google_calendar', 'email', 'twitter', 'linkedin', 'instagram'];

        return view('merchant.agents.edit', compact('agent', 'merchant', 'parentAgents', 'availableRoles', 'availableTools'));
    }

    /**
     * Update the specified agent
     */
    public function update(Request $request, Agent $agent)
    {
        $this->authorize('update', $agent);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'role' => 'required|in:CEO,CMO,CFO,CTO,HR,CUSTOM',
            'system_prompt' => 'required|string|min:10',
            'parent_id' => 'nullable|exists:agents,id',
            'model_name' => 'nullable|string',
            'enabled_tools' => 'nullable|array',
            'enabled_tools.*' => 'string',
            'description' => 'nullable|string',
            'avatar_url' => 'nullable|url',
            'is_active' => 'nullable|boolean',
        ]);

        try {
            $agent->update([
                'name' => $validated['name'],
                'role' => $validated['role'],
                'system_prompt' => $validated['system_prompt'],
                'parent_id' => $validated['parent_id'] ?? null,
                'model_name' => $validated['model_name'] ?? $agent->model_name,
                'enabled_tools' => $validated['enabled_tools'] ?? $agent->enabled_tools,
                'description' => $validated['description'] ?? $agent->description,
                'avatar_url' => $validated['avatar_url'] ?? $agent->avatar_url,
                'is_active' => $validated['is_active'] ?? true,
            ]);

            return back()->with('success', "Agent '{$agent->name}' updated successfully!");
        } catch (\Exception $e) {
            return back()
                ->withInput()
                ->with('error', 'Failed to update agent: ' . $e->getMessage());
        }
    }

    /**
     * Delete the specified agent
     */
    public function destroy(Agent $agent)
    {
        $this->authorize('delete', $agent);

        try {
            $agentName = $agent->name;
            $agent->delete();

            return redirect()
                ->route('merchant.agents.index')
                ->with('success', "Agent '{$agentName}' deleted successfully!");
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete agent: ' . $e->getMessage());
        }
    }

    /**
     * Add knowledge/training data to an agent
     */
    public function addKnowledge(Request $request, Agent $agent)
    {
        $this->authorize('update', $agent);

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'data_type' => 'required|in:text,file,url,context',
            'content' => 'required_if:data_type,text,context|string',
            'source_url' => 'required_if:data_type,url|url|nullable',
        ]);

        try {
            $knowledge = $agent->knowledge()->create([
                'title' => $validated['title'] ?? 'Knowledge Entry',
                'data_type' => $validated['data_type'],
                'content' => $validated['content'] ?? '',
                'source_url' => $validated['source_url'] ?? null,
                'is_active' => true,
            ]);

            return back()->with('success', 'Knowledge added successfully! Agent can now reference this information.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to add knowledge: ' . $e->getMessage());
        }
    }

    /**
     * Remove knowledge entry
     */
    public function removeKnowledge(Agent $agent, AgentKnowledge $knowledge)
    {
        $this->authorize('update', $agent);

        if ($agent->id !== $knowledge->agent_id) {
            abort(403);
        }

        $knowledge->delete();

        return back()->with('success', 'Knowledge removed successfully!');
    }

    /**
     * Enable/Disable tool access for agent
     */
    public function updateToolAccess(Request $request, Agent $agent)
    {
        $this->authorize('update', $agent);

        $validated = $request->validate([
            'enabled_tools' => 'required|array',
        ]);

        try {
            $agent->update(['enabled_tools' => $validated['enabled_tools']]);

            return response()->json([
                'success' => true,
                'message' => 'Tool access updated successfully!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update tools: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test the agent with a simple message
     */
    public function testAgent(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $validated = $request->validate([
            'message' => 'required|string|min:1|max:1000',
        ]);

        try {
            $service = new \App\Services\OpenRouterService();
            $service->setAgent($agent);

            $result = $service->chat($validated['message'], session()->getId());

            if ($result['success']) {
                return response()->json([
                    'success' => true,
                    'message' => $result['message'],
                    'session_id' => $result['session_id'],
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Test failed: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Test OpenRouter API connection
     */
    public function testApiConnection()
    {
        try {
            $service = new \App\Services\OpenRouterService();
            $result = $service->testConnection();

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }
}