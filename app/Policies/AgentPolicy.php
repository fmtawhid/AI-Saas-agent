<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Agent;

class AgentPolicy
{
    /**
     * Determine if the user can view the agent
     */
    public function view(User $user, Agent $agent): bool
    {
        // User's merchant must own the agent
        return $user->merchant && $user->merchant->id === $agent->merchant_id;
    }

    /**
     * Determine if the user can create agents
     */
    public function create(User $user): bool
    {
        return $user->merchant && $user->merchant->status === 'verified';
    }

    /**
     * Determine if the user can update the agent
     */
    public function update(User $user, Agent $agent): bool
    {
        return $user->merchant && $user->merchant->id === $agent->merchant_id;
    }

    /**
     * Determine if the user can delete the agent
     */
    public function delete(User $user, Agent $agent): bool
    {
        return $user->merchant && $user->merchant->id === $agent->merchant_id;
    }
}
