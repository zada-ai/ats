<?php

namespace App\Policies;

use App\Models\Candidate;
use App\Models\CandidateDocument;
use App\Models\User;

class CandidateDocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['documents.viewAny', 'documents.viewOwn']);
    }

    public function view(User $user, CandidateDocument $document): bool
    {
        if ($user->hasPermissionTo('documents.viewAny')) {
            if ($this->isScopedVerifier($user)) {
                return (int) $document->assigned_verifier_id === (int) $user->id;
            }

            return true;
        }

        return $user->hasPermissionTo('documents.viewOwn') && $this->ownsDocument($user, $document);
    }

    public function upload(User $user, Candidate $candidate): bool
    {
        if ($user->hasPermissionTo('documents.uploadAny')) {
            return true;
        }

        return $user->hasPermissionTo('documents.uploadOwn')
            && $candidate->user_id !== null
            && (int) $candidate->user_id === (int) $user->id
            && $candidate->account_ownership_verified_at !== null;
    }

    public function review(User $user, CandidateDocument $document): bool
    {
        if ($this->ownsDocument($user, $document)) {
            return false; // Candidates/dual-hatted users may NEVER review their own documents.
        }

        if (! $user->hasPermissionTo('documents.review')) {
            return false;
        }

        if ($document->assigned_verifier_id !== null && $user->hasRole('Document Verifier')) {
            return (int) $document->assigned_verifier_id === (int) $user->id;
        }

        return true;
    }

    public function approve(User $user, CandidateDocument $document): bool
    {
        if ($this->ownsDocument($user, $document)) {
            return false; // Never self-approve.
        }

        return $user->hasPermissionTo('documents.approve') && $this->review($user, $document);
    }

    public function download(User $user, CandidateDocument $document): bool
    {
        if ($user->hasPermissionTo('documents.downloadAny')) {
            if ($this->isScopedVerifier($user)) {
                return (int) $document->assigned_verifier_id === (int) $user->id;
            }

            return true;
        }

        return $user->hasPermissionTo('documents.downloadOwn') && $this->ownsDocument($user, $document);
    }

    private function isScopedVerifier(User $user): bool
    {
        return $user->hasRole('Document Verifier') && ! $user->hasAnyRole(['Super Admin', 'Administrator']);
    }

    private function ownsDocument(User $user, CandidateDocument $document): bool
    {
        $candidate = $document->candidate;

        return $candidate !== null
            && $candidate->user_id !== null
            && (int) $candidate->user_id === (int) $user->id
            && $candidate->account_ownership_verified_at !== null;
    }
}
