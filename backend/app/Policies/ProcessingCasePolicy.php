<?php

namespace App\Policies;

use App\Models\ProcessingCase;
use App\Models\User;

class ProcessingCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['processing.viewAny', 'processing.viewOwn']);
    }

    public function view(User $user, ProcessingCase $processingCase): bool
    {
        if ($user->hasPermissionTo('processing.viewAny')) {
            return true;
        }

        if ($user->hasRole('Employer')) {
            return $user->hasPermissionTo('processing.viewOwn')
                && $user->employer_id !== null
                && $user->employer_verified_at !== null
                && (int) $processingCase->demand?->employer_id === (int) $user->employer_id;
        }

        return $user->hasPermissionTo('processing.viewOwn')
            && $processingCase->candidate?->user_id !== null
            && (int) $processingCase->candidate->user_id === (int) $user->id
            && $processingCase->candidate->account_ownership_verified_at !== null;
    }

    public function update(User $user, ProcessingCase $processingCase): bool
    {
        return $user->hasPermissionTo('processing.update');
    }
}
