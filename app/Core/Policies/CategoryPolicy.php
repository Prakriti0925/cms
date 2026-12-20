<?php

namespace App\Core\Policies;

use App\Content\Models\Category;
use App\Core\Enums\Role;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function view(User $user, Category $category): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function update(User $user, Category $category): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function delete(User $user, Category $category): bool
    {
        return $user->isAdministrator();
    }
}
