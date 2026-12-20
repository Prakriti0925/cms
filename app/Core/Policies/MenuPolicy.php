<?php

namespace App\Core\Policies;

use App\Content\Models\Menu;
use App\Models\User;

class MenuPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role?->canManageMenus() ?? false;
    }

    public function view(User $user, Menu $menu): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->role?->canManageMenus() ?? false;
    }

    public function update(User $user, Menu $menu): bool
    {
        return $user->role?->canManageMenus() ?? false;
    }

    public function delete(User $user, Menu $menu): bool
    {
        return $user->isAdministrator();
    }
}
