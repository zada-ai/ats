<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        if ($user->hasPermissionTo('applications.viewAny')) {
            return true;
        }

        if ($user->hasRole('Employer')) {
            return $user->hasPermissionTo('applications.viewOwn')
                && $user->employer_id !== null
                && $user->employer_verified_at !== null
                && (int) $application->demand?->employer_id === (int) $user->employer_id;
        }

        return $user->hasPermissionTo('applications.viewOwn')
            && $application->candidate?->user_id !== null
            && (int) $application->candidate->user_id === (int) $user->id
            && $application->candidate->account_ownership_verified_at !== null;
    }

    public function decide(User $user, Application $application): bool
    {
        if (! $user->hasPermissionTo('applications.decide')) {
            return false;
        }

        if ($user->hasRole('Employer')) {
            return $user->employer_id !== null
                && $user->employer_verified_at !== null
                && (int) $application->demand?->employer_id === (int) $user->employer_id;
        }

        return true;
    }
}
