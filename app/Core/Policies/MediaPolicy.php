<?php

namespace App\Core\Policies;

use App\Content\Models\Media;
use App\Core\Enums\Role;
use App\Models\User;

class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function view(User $user, Media $media): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function update(User $user, Media $media): bool
    {
        if ($user->hasRole(Role::Administrator, Role::Editor)) {
            return true;
        }

        return $user->isAuthor() && $media->uploaded_by === $user->getKey();
    }

    public function delete(User $user, Media $media): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function restore(User $user, Media $media): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function forceDelete(User $user, Media $media): bool
    {
        return $user->isAdministrator();
    }
}
