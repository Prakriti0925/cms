<?php

namespace App\Core\Policies;

use App\Content\Models\Post;
use App\Core\Enums\Role;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function view(User $user, Post $post): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor, Role::Author);
    }

    public function update(User $user, Post $post): bool
    {
        if ($user->hasRole(Role::Administrator, Role::Editor)) {
            return true;
        }

        return $user->isAuthor() && $post->author_id === $user->getKey();
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->hasRole(Role::Administrator, Role::Editor)) {
            return true;
        }

        return $user->isAuthor() && $post->author_id === $user->getKey() && $post->status === 'draft';
    }

    public function publish(User $user, Post $post): bool
    {
        return $user->role?->canPublish() ?? false;
    }
}
