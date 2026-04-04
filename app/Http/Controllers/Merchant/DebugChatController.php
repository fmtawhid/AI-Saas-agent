<?php

namespace App\Http\Controllers\Merchant;

use App\Models\Agent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DebugChatController extends \App\Http\Controllers\Controller
{
    /**
     * Test chat history endpoint
     */
    public function testChatHistory(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->merchant) {
            return response()->json(['error' => 'Not authenticated'], 401);
        }

        // Get all agents for this merchant
        $agents = $user->merchant->agents()->take(1)->get();
        if ($agents->isEmpty()) {
            return response()->json(['message' => 'No agents for merchant']);
        }

        $agent = $agents->first();

        // Test 1: Get all chat history
        $allChats = $agent->getConversationHistory(null, 50);
        
        // Test 2: Group by session
        $sessionGroups = $allChats->groupBy('session_id');

        return response()->json([
            'merchant_id' => $user->merchant->id,
            'agent_id' => $agent->id,
            'agent_name' => $agent->name,
            'total_messages' => $allChats->count(),
            'session_groups' => $sessionGroups->map(function($group) {
                return [
                    'count' => $group->count(),
                    'first_message' => $group->first()->message ?? null,
                    'last_message' => $group->last()->message ?? null,
                ];
            }),
            'messages_by_session' => $sessionGroups->map(function($group) {
                return $group->map(function($msg) {
                    return [
                        'id' => $msg->id,
                        'role' => $msg->sender_role,
                        'message' => substr($msg->message, 0, 50) . '...',
                        'session_id' => $msg->session_id,
                        'created_at' => $msg->created_at->toIso8601String(),
                    ];
                });
            }),
        ]);
    }
}
