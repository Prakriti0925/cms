<?php

namespace App\Core\Policies;

use App\Content\Models\FormSubmission;
use App\Core\Enums\Role;
use App\Models\User;

class FormSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasRole(Role::Administrator, Role::Editor);
    }

    public function view(User $user, FormSubmission $submission): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, FormSubmission $submission): bool
    {
        return false;
    }

    public function delete(User $user, FormSubmission $submission): bool
    {
        return false;
    }
}
