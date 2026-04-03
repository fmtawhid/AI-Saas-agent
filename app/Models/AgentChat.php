<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentChat extends Model
{
    protected $table = 'agent_chats';

    protected $fillable = [
        'merchant_id',
        'agent_id',
        'user_id',
        'sender_role',
        'message',
        'metadata',
        'session_id',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    /**
     * The merchant this chat belongs to
     */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /**
     * The agent this chat is associated with
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * The user who sent the message (if applicable)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get scope for a specific session
     */
    public function scopeInSession($query, ?string $sessionId)
    {
        if ($sessionId) {
            return $query->where('session_id', $sessionId);
        }
        return $query;
    }

    /**
     * Get scope for user messages only
     */
    public function scopeUserMessages($query)
    {
        return $query->where('sender_role', 'user');
    }

    /**
     * Get scope for assistant messages only
     */
    public function scopeAssistantMessages($query)
    {
        return $query->where('sender_role', 'assistant');
    }
}
