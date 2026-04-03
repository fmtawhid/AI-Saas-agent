<?php

namespace App\Http\Controllers\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\AgentChat;
use App\Services\OpenRouterService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class AiChatController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the chat interface
     */
    public function index()
    {
        $merchant = auth()->user()->merchant;
        $agents = $merchant->agents()->active()->get();

        if ($agents->isEmpty()) {
            return redirect()->route('merchant.agents.create')
                ->with('info', 'Please create an AI agent first to start chatting.');
        }

        return view('merchant.chat.index', compact('agents'));
    }

    /**
     * Get conversation history for specific agent/session
     */
    public function getHistory(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $sessionId = $request->query('session_id');
        $limit = $request->query('limit', 20);

        $chats = $agent->getConversationHistory($sessionId, $limit);

        return response()->json([
            'success' => true,
            'data' => $chats->map(fn($chat) => [
                'id' => $chat->id,
                'role' => $chat->sender_role,
                'message' => $chat->message,
                'created_at' => $chat->created_at->toIso8601String(),
            ]),
        ]);
    }

    /**
     * Send message to agent and get response
     * Main endpoint for chat functionality
     */
    public function sendMessage(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $validated = $request->validate([
            'message' => 'required|string|min:1|max:2000',
            'session_id' => 'nullable|string',
        ]);

        try {
            // Use existing session or create new
            $sessionId = $validated['session_id'] ?? Str::uuid()->toString();

            // Initialize OpenRouter service
            $service = new OpenRouterService();
            $service->setAgent($agent);

            // Get AI response
            $result = $service->chat(
                $validated['message'],
                $sessionId,
                ['ip' => $request->ip(), 'user_agent' => $request->userAgent()]
            );

            if (!$result['success']) {
                return response()->json([
                    'success' => false,
                    'message' => $result['message'],
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'session_id' => $sessionId,
                'agent_name' => $agent->name,
                'chat_id' => $result['data']['chat_id'] ?? null,
                'data' => $result['data'],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Stream chat response (for real-time updates)
     * Uses EventSource/SSE for streaming
     */
    public function streamMessage(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $validated = $request->validate([
            'message' => 'required|string|min:1|max:2000',
            'session_id' => 'nullable|string',
        ]);

        $sessionId = $validated['session_id'] ?? Str::uuid()->toString();

        return response()->stream(function () use ($agent, $validated, $sessionId) {
            $service = new OpenRouterService();
            $service->setAgent($agent);

            // Log user message first
            $agent->logChat($validated['message'], 'user', $sessionId);

            // Stream response
            $service->chatStream(
                $validated['message'],
                function ($chunk) {
                    echo "data: " . json_encode(['chunk' => $chunk]) . "\n\n";
                    flush();
                },
                $sessionId
            );
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * Create a new chat session
     */
    public function createSession(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $sessionId = Str::uuid()->toString();

        return response()->json([
            'success' => true,
            'session_id' => $sessionId,
            'agent' => [
                'id' => $agent->id,
                'name' => $agent->name,
                'role' => $agent->role,
                'avatar_url' => $agent->avatar_url,
            ],
        ]);
    }

    /**
     * Save chat session with name/description
     */
    public function saveSession(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $validated = $request->validate([
            'session_id' => 'required|string',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
        ]);

        try {
            // Update metadata for all chats in this session
            AgentChat::where('agent_id', $agent->id)
                ->where('session_id', $validated['session_id'])
                ->update([
                    'metadata->session_name' => $validated['name'],
                    'metadata->session_description' => $validated['description'],
                ]);

            return response()->json([
                'success' => true,
                'message' => 'Session saved successfully!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save session: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get all sessions for an agent
     */
    public function getSessions(Agent $agent)
    {
        $this->authorize('view', $agent);

        $sessions = $agent->chats()
            ->distinct()
            ->whereNotNull('session_id')
            ->select('session_id')
            ->selectRaw('MAX(created_at) as last_message')
            ->selectRaw('COUNT(*) as message_count')
            ->groupBy('session_id')
            ->orderByDesc('last_message')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'sessions' => $sessions,
        ]);
    }

    /**
     * Delete a chat session
     */
    public function deleteSession(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $validated = $request->validate([
            'session_id' => 'required|string',
        ]);

        try {
            AgentChat::where('agent_id', $agent->id)
                ->where('session_id', $validated['session_id'])
                ->delete();

            return response()->json([
                'success' => true,
                'message' => 'Session deleted successfully!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete session: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get agent statistics
     */
    public function getStats(Agent $agent)
    {
        $this->authorize('view', $agent);

        $stats = [
            'total_messages' => $agent->chats()->count(),
            'user_messages' => $agent->chats()->where('sender_role', 'user')->count(),
            'assistant_messages' => $agent->chats()->where('sender_role', 'assistant')->count(),
            'total_sessions' => $agent->chats()->distinct()->count('session_id'),
            'knowledge_entries' => $agent->knowledge()->active()->count(),
            'sub_agents' => $agent->subAgents()->active()->count(),
            'last_chat' => $agent->chats()->latest()->first()?->created_at,
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Export chat history
     */
    public function exportHistory(Request $request, Agent $agent)
    {
        $this->authorize('view', $agent);

        $validated = $request->validate([
            'session_id' => 'nullable|string',
            'format' => 'required|in:json,csv',
        ]);

        $query = $agent->chats();

        if ($validated['session_id']) {
            $query->where('session_id', $validated['session_id']);
        }

        $chats = $query->orderBy('created_at')->get();

        if ($validated['format'] === 'json') {
            return response()->json($chats->toArray());
        }

        // CSV format
        $csv = "Timestamp,Role,Message\n";
        foreach ($chats as $chat) {
            $csv .= sprintf(
                '"%s","%s","%s"' . "\n",
                $chat->created_at,
                $chat->sender_role,
                str_replace('"', '""', $chat->message)
            );
        }

        return response($csv)
            ->header('Content-Type', 'text/csv')
            ->header('Content-Disposition', 'attachment; filename="agent_chat_' . $agent->id . '.csv"');
    }
}
