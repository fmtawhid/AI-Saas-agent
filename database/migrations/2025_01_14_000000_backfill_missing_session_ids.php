<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Models\AgentChat;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Backfill missing session IDs
        // Group consecutive messages by agent to create sessions
        $chats = AgentChat::whereNull('session_id')
            ->orderBy('agent_id')
            ->orderBy('created_at')
            ->get();

        $sessionMap = []; // Store session_id for each agent

        foreach ($chats as $chat) {
            $key = $chat->agent_id . '_' . $chat->merchant_id;
            
            // Generate a new session ID if we haven't created one for this agent yet
            if (!isset($sessionMap[$key])) {
                $sessionMap[$key] = Str::uuid()->toString();
            }
            
            // Update the chat with the session ID
            $chat->update(['session_id' => $sessionMap[$key]]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // This is not reversible - we won't clear session IDs
    }
};
