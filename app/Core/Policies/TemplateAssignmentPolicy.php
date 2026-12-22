<?php

namespace App\Core\Policies;

use App\Core\Enums\Role;
use App\Models\User;
use App\Themes\Models\TemplateAssignment;

class TemplateAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function view(User $user, TemplateAssignment $assignment): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function update(User $user, TemplateAssignment $assignment): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function delete(User $user, TemplateAssignment $assignment): bool
    {
        return $user->isAdministrator();
    }
}
