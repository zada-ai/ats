<?php

namespace App\Policies;

use App\Models\Employer;
use App\Models\User;

class EmployerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['employers.viewAny', 'employers.viewOwn']);
    }

    public function view(User $user, Employer $employer): bool
    {
        if ($user->hasPermissionTo('employers.viewAny')) {
            return true;
        }

        return $user->hasPermissionTo('employers.viewOwn')
            && $user->employer_id !== null
            && $user->employer_verified_at !== null
            && (int) $user->employer_id === (int) $employer->id;
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('employers.create');
    }

    public function update(User $user, Employer $employer): bool
    {
        if ($user->hasPermissionTo('employers.updateAny')) {
            return true;
        }

        return $user->hasPermissionTo('employers.updateOwn')
            && $user->employer_id !== null
            && $user->employer_verified_at !== null
            && (int) $user->employer_id === (int) $employer->id;
    }
}
