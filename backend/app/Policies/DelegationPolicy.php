<?php

namespace App\Policies;

use App\Models\Delegation;
use App\Models\Invitation;
use App\Models\User;

class DelegationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['delegations.viewAny', 'delegations.viewOwn']);
    }

    public function view(User $user, Delegation $delegation): bool
    {
        if ($user->hasPermissionTo('delegations.viewAny')) {
            return true;
        }

        if ($user->hasRole('Employer')) {
            return $user->hasPermissionTo('delegations.viewOwn')
                && $user->employer_id !== null
                && $user->employer_verified_at !== null
                && (int) $delegation->demand?->employer_id === (int) $user->employer_id;
        }

        return $user->hasPermissionTo('delegations.viewOwn')
            && $delegation->invitations()
                ->whereHas('candidate', fn ($q) => $q->where('user_id', $user->id)->whereNotNull('account_ownership_verified_at'))
                ->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('delegations.create');
    }

    public function invite(User $user, Delegation $delegation): bool
    {
        return $user->hasPermissionTo('delegations.invite');
    }

    public function rsvp(User $user, Invitation $invitation): bool
    {
        if (! $user->hasPermissionTo('delegations.rsvpOwn')) {
            return false;
        }

        $candidate = $invitation->candidate;

        return $candidate !== null
            && $candidate->user_id !== null
            && (int) $candidate->user_id === (int) $user->id
            && $candidate->account_ownership_verified_at !== null;
    }

    public function assess(User $user, Invitation $invitation): bool
    {
        if (! $user->hasPermissionTo('delegations.assess')) {
            return false;
        }

        if ($user->hasRole('Employer')) {
            return $user->employer_id !== null
                && $user->employer_verified_at !== null
                && (int) $invitation->delegation?->demand?->employer_id === (int) $user->employer_id;
        }

        return true;
    }
}
