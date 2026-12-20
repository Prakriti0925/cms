<?php

namespace App\Core\Policies;

use App\Content\Models\Tag;
use App\Core\Enums\Role;
use App\Models\User;

class TagPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function view(User $user, Tag $tag): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function update(User $user, Tag $tag): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function delete(User $user, Tag $tag): bool
    {
        return $user->isAdministrator();
    }
}
