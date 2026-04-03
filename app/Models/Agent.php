<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id',
        'parent_id',
        'name',
        'role',
        'system_prompt',
        'model_name',
        'enabled_tools',
        'settings',
        'is_active',
        'priority',
        'avatar_url',
        'description',
    ];

    protected $casts = [
        'enabled_tools' => 'array',
        'settings' => 'array',
        'is_active' => 'boolean',
    ];

    /**
     * Relationships
     */

    /**
     * The merchant this agent belongs to
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * The parent agent (if this is a sub-agent)
     */
    public function parentAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'parent_id');
    }

    /**
     * Sub-agents that report to this agent
     */
    public function subAgents(): HasMany
    {
        return $this->hasMany(Agent::class, 'parent_id');
    }

    /**
     * Knowledge base for this agent
     */
    public function knowledge(): HasMany
    {
        return $this->hasMany(AgentKnowledge::class);
    }

    /**
     * Chat history for this agent
     */
    public function chats(): HasMany
    {
        return $this->hasMany(AgentChat::class);
    }

    /**
     * ============================================
     * BUSINESS LOGIC METHODS
     * ============================================
     */

    /**
     * Check if this agent (or its parent) has access to a specific tool
     * 
     * @param string $tool Tool name (e.g., 'facebook', 'whatsapp', 'google_calendar')
     * @return bool
     */
    public function hasToolAccess(string $tool): bool
    {
        // If this agent has the tool enabled
        if (in_array($tool, $this->enabled_tools ?? [])) {
            return true;
        }

        // If this is a boss-level agent (no parent), check if merchant allows delegation
        if ($this->parent_id === null && $this->merchant) {
            // Boss agents can delegate to sub-agents if the merchant allows it
            // You can add merchant-level settings for this
            return true;
        }

        // If this is a sub-agent, check parent's settings for inheritance
        if ($this->parentAgent && $this->parentAgent->hasToolAccess($tool)) {
            // Sub-agent can inherit parent's tool access (if configured)
            return true;
        }

        return false;
    }

    /**
     * Get all active tools for this agent (including inherited)
     * 
     * @return array
     */
    public function getAllAvailableTools(): array
    {
        $tools = $this->enabled_tools ?? [];

        // If parent agent exists, merge parent tools
        if ($this->parentAgent && $this->parent_id !== null) {
            $tools = array_unique(array_merge($tools, $this->parentAgent->getAllAvailableTools()));
        }

        return $tools;
    }

    /**
     * Check if this is a CEO-level agent (top-level boss with no parent)
     * 
     * @return bool
     */
    public function isBossAgent(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * Prepare system prompt with merchant context and knowledge
     * Used when sending to OpenRouter API
     * 
     * @return string
     */
    public function getEnrichedSystemPrompt(): string
    {
        $prompt = $this->system_prompt;

        // Add merchant context
        if ($this->merchant) {
            $prompt .= "\n\n--- MERCHANT CONTEXT ---\n";
            $prompt .= "You are working for: {$this->merchant->business_name}\n";
            $prompt .= "Merchant ID: {$this->merchant->id}\n";
        }

        // Add knowledge base context
        $activeKnowledge = $this->knowledge()
            ->where('is_active', true)
            ->pluck('content')
            ->toArray();

        if (!empty($activeKnowledge)) {
            $prompt .= "\n\n--- KNOWLEDGE BASE ---\n";
            $prompt .= implode("\n---\n", $activeKnowledge);
        }

        // Add available tools info
        $availableTools = $this->getAllAvailableTools();
        if (!empty($availableTools)) {
            $prompt .= "\n\n--- AVAILABLE TOOLS ---\n";
            $prompt .= "You have access to the following tools: " . implode(", ", $availableTools);
            $prompt .= "\nAlways inform the user which tool you're using when performing actions.";
        }

        // Add project/task management API for CEO agents
        if ($this->isBossAgent()) {
            $prompt .= "\n\n--- PROJECT & TASK MANAGEMENT APIs ---\n";
            $prompt .= "You can manage projects and tasks via these API endpoints:\n\n";
            $prompt .= "PROJECTS:\n";
            $prompt .= "  - GET /merchant/agent/actions/agents/{agent_id}/projects - List all projects\n";
            $prompt .= "  - POST /merchant/agent/actions/agents/{agent_id}/projects - Create new project (body: {name, description, status})\n";
            $prompt .= "  - PUT /merchant/agent/actions/agents/{agent_id}/projects/{project_id} - Update project\n";
            $prompt .= "  - DELETE /merchant/agent/actions/agents/{agent_id}/projects/{project_id} - Delete project\n\n";
            $prompt .= "TASKS:\n";
            $prompt .= "  - GET /merchant/agent/actions/agents/{agent_id}/projects/{project_id}/tasks - List tasks for project\n";
            $prompt .= "  - POST /merchant/agent/actions/agents/{agent_id}/projects/{project_id}/tasks - Create task (body: {title, description, status, priority, due_date})\n";
            $prompt .= "  - PUT /merchant/agent/actions/agents/{agent_id}/projects/{project_id}/tasks/{task_id} - Update task\n";
            $prompt .= "  - DELETE /merchant/agent/actions/agents/{agent_id}/projects/{project_id}/tasks/{task_id} - Delete task\n\n";
            $prompt .= "SUMMARY:\n";
            $prompt .= "  - GET /merchant/agent/actions/agents/{agent_id}/summary - Get project/task overview\n\n";
            $prompt .= "Status values: Projects (active, paused, completed, archived) | Tasks (open, in_progress, completed, on_hold)\n";
            $prompt .= "Priority values: low, medium, high, urgent\n";
            $prompt .= "Use these APIs to manage your team's projects and tasks efficiently.";
        }

        return $prompt;
    }

    /**
     * Log a chat message to history
     * 
     * @param string $message
     * @param string $senderRole 'user' or 'assistant'
     * @param string|null $sessionId
     * @param array|null $metadata
     * @return AgentChat
     */
    public function logChat(
        string $message,
        string $senderRole = 'assistant',
        ?string $sessionId = null,
        ?array $metadata = null
    ): AgentChat {
        return $this->chats()->create([
            'merchant_id' => $this->merchant_id,
            'user_id' => auth('web')->id() ?? null,
            'sender_role' => $senderRole,
            'message' => $message,
            'session_id' => $sessionId,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Get conversation history for this agent
     * 
     * @param string|null $sessionId
     * @param int $limit
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getConversationHistory(?string $sessionId = null, int $limit = 20)
    {
        $query = $this->chats();

        if ($sessionId) {
            $query->where('session_id', $sessionId);
        }

        return $query->latest()->take($limit)->get()->reverse();
    }

    /**
     * Format conversation history for API consumption
     * 
     * @param string|null $sessionId
     * @param int $limit
     * @return array Format: [['role' => 'user|assistant', 'content' => 'message'], ...]
     */
    public function getFormattedConversationHistory(?string $sessionId = null, int $limit = 20): array
    {
        $chats = $this->getConversationHistory($sessionId, $limit);

        return $chats->map(function ($chat) {
            return [
                'role' => $chat->sender_role === 'user' ? 'user' : 'assistant',
                'content' => $chat->message,
            ];
        })->toArray();
    }

    /**
     * Find a sub-agent by role or name for delegation
     * Used for Agent-to-Agent delegation (e.g., CEO delegates to CMO)
     * 
     * @param string $roleOrName
     * @return self|null
     */
    public function delegateTo(string $roleOrName): ?self
    {
        return $this->subAgents()
            ->where('is_active', true)
            ->where(function ($query) use ($roleOrName) {
                $query->where('role', $roleOrName)
                      ->orWhere('name', 'like', "%{$roleOrName}%");
            })
            ->first();
    }

    /**
     * Get scope for active agents only
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get scope for agents by merchant
     */
    public function scopeForMerchant($query, int $merchantId)
    {
        return $query->where('merchant_id', $merchantId);
    }

    /**
     * Get scope for boss-level agents
     */
    public function scopeBossAgents($query)
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Get scope for sub-agents
     */
    public function scopeSubAgents($query)
    {
        return $query->whereNotNull('parent_id');
    }
}
