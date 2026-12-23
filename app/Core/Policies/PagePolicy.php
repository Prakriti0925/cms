<?php

namespace App\Core\Policies;

use App\Content\Models\Page;
use App\Core\Enums\Role;
use App\Models\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function view(User $user, Page $page): bool
    {
        if ($user->hasRole(Role::Administrator, Role::Editor)) {
            return true;
        }

        return $user->isAuthor() && ($page->author_id === $user->getKey() || $page->isPublished());
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function update(User $user, Page $page): bool
    {
        if ($user->hasRole(Role::Administrator, Role::Editor)) {
            return true;
        }

        return $user->isAuthor() && $page->author_id === $user->getKey();
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function restore(User $user, Page $page): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function forceDelete(User $user, Page $page): bool
    {
        return $user->isAdministrator();
    }

    public function publish(User $user, Page $page): bool
    {
        return $user->role?->canPublish() ?? false;
    }

    public function lockBlocks(User $user): bool
    {
        return $user->isAdministrator();
    }

    public function manageCustomCode(User $user): bool
    {
        return $user->isAdministrator();
    }
}
