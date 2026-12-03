<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\User;

class CandidatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['candidates.viewAny', 'candidates.viewOwn']);
    }

    public function view(User $user, Candidate $candidate): bool
    {
        if ($user->hasPermissionTo('candidates.viewAny')) {
            if ($user->hasRole('Employer')) {
                return $this->employerHasAccess($user, $candidate);
            }

            return true;
        }

        return $user->hasPermissionTo('candidates.viewOwn') && $this->ownsCandidate($user, $candidate);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo('candidates.create');
    }

    public function update(User $user, Candidate $candidate): bool
    {
        if ($user->hasPermissionTo('candidates.updateAny')) {
            return true;
        }

        return $user->hasPermissionTo('candidates.updateOwn') && $this->ownsCandidate($user, $candidate);
    }

    public function nadraCheck(User $user, Candidate $candidate): bool
    {
        return $user->hasPermissionTo('candidates.nadraCheck');
    }

    private function ownsCandidate(User $user, Candidate $candidate): bool
    {
        return $candidate->user_id !== null
            && (int) $candidate->user_id === (int) $user->id
            && $candidate->account_ownership_verified_at !== null;
    }

    private function employerHasAccess(User $user, Candidate $candidate): bool
    {
        if (! $user->employer_id || ! $user->employer_verified_at) {
            return false;
        }

        return $candidate->applications()
            ->whereIn('status', ['Shortlisted', 'Interview Scheduled', 'Selected', 'Offer Issued', 'Visa', 'Protector', 'Ready for Deployment'])
            ->whereHas('demand', fn ($q) => $q->where('employer_id', $user->employer_id))
            ->exists();
    }
}
