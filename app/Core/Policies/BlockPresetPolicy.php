<?php

namespace App\Core\Policies;

use App\Core\Enums\Role;
use App\Models\User;
use App\PageBuilder\Models\BlockPreset;

class BlockPresetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function view(User $user, BlockPreset $preset): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function update(User $user, BlockPreset $preset): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function delete(User $user, BlockPreset $preset): bool
    {
        return $user->isAdministrator();
    }
}
