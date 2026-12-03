<?php

namespace App\Policies;

use App\Models\ClientCvSubmission;
use App\Models\User;

class ClientCvSubmissionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['clientCvs.viewAny', 'clientCvs.viewOwn']);
    }

    public function download(User $user, ClientCvSubmission $submission): bool
    {
        if ($user->hasPermissionTo('clientCvs.downloadAny')) {
            return true;
        }

        return $user->hasPermissionTo('clientCvs.downloadOwn')
            && $submission->user_id !== null
            && (int) $submission->user_id === (int) $user->id
            && $submission->account_ownership_verified_at !== null;
    }

    public function contact(User $user, ClientCvSubmission $submission): bool
    {
        return $user->hasPermissionTo('clientCvs.contact');
    }
}
