<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentKnowledge extends Model
{
    use SoftDeletes;

    protected $table = 'agent_knowledge';

    protected $fillable = [
        'agent_id',
        'data_type',
        'title',
        'content',
        'source_url',
        'file_path',
        'usage_count',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * The agent this knowledge belongs to
     */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    /**
     * Increment usage count
     */
    public function incrementUsage()
    {
        $this->increment('usage_count');
    }

    /**
     * Get scope for active knowledge
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get scope by data type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('data_type', $type);
    }
}
