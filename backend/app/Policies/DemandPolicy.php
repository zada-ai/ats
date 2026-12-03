<?php

namespace App\Policies;

use App\Models\Demand;
use App\Models\User;

class DemandPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['demands.viewAny', 'demands.viewOwn']);
    }

    public function view(User $user, Demand $demand): bool
    {
        if ($user->hasPermissionTo('demands.viewAny')) {
            return true;
        }

        return $user->hasPermissionTo('demands.viewOwn')
            && $user->employer_id !== null
            && $user->employer_verified_at !== null
            && (int) $demand->employer_id === (int) $user->employer_id;
    }

    public function create(User $user): bool
    {
        if (! $user->hasPermissionTo('demands.create')) {
            return false;
        }

        if ($user->hasRole('Employer')) {
            return $user->employer_id !== null && $user->employer_verified_at !== null;
        }

        return true;
    }

    public function update(User $user, Demand $demand): bool
    {
        return $user->hasPermissionTo('demands.updateAny');
    }

    public function match(User $user, Demand $demand): bool
    {
        return $user->hasPermissionTo('demands.match');
    }

    public function shortlist(User $user, Demand $demand): bool
    {
        return $user->hasPermissionTo('demands.shortlist');
    }
}
