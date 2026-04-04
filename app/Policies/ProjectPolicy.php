<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Project;

class ProjectPolicy
{
    /**
     * Determine if the user can view the project
     */
    public function view(User $user, Project $project): bool
    {
        // Check if user's merchant owns the project
        return $user->merchant && $user->merchant->id === $project->merchant_id;
    }

    /**
     * Determine if the user can create a project
     */
    public function create(User $user): bool
    {
        return $user->merchant !== null;
    }

    /**
     * Determine if the user can update the project
     */
    public function update(User $user, Project $project): bool
    {
        return $user->merchant && $user->merchant->id === $project->merchant_id;
    }

    /**
     * Determine if the user can delete the project
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->merchant && $user->merchant->id === $project->merchant_id;
    }
}
