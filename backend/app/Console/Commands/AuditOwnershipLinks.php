<?php

namespace App\Console\Commands;

use App\Models\Candidate;
use App\Models\ClientCvSubmission;
use App\Models\User;
use Illuminate\Console\Command;

class AuditOwnershipLinks extends Command
{
    protected $signature = 'ats:audit-ownership-links';

    protected $description = 'Detect duplicate or ambiguous email/ownership links across users, candidates, and CV submissions without mutating records.';

    public function handle(): int
    {
        $duplicateCandidateEmails = Candidate::query()
            ->whereNotNull('email')
            ->select('email')
            ->groupBy('email')
            ->havingRaw('count(*) > 1')
            ->pluck('email');

        $this->info('Duplicate candidate emails found: '.$duplicateCandidateEmails->count());
        foreach ($duplicateCandidateEmails as $email) {
            $this->warn(" - Ambiguous email in candidates: {$email}");
        }

        $unlinkedCandidates = Candidate::query()->whereNull('user_id')->count();
        $unverifiedLinks = Candidate::query()
            ->whereNotNull('user_id')
            ->whereNull('account_ownership_verified_at')
            ->count();

        $unlinkedCvs = ClientCvSubmission::query()->whereNull('user_id')->count();
        $unverifiedEmployers = User::query()
            ->where('role', 'Employer')
            ->where(fn ($q) => $q->whereNull('employer_id')->orWhereNull('employer_verified_at'))
            ->count();

        $this->table(
            ['Metric', 'Count'],
            [
                ['Unlinked candidates', $unlinkedCandidates],
                ['Linked candidates missing ownership verification', $unverifiedLinks],
                ['Unlinked client CV submissions', $unlinkedCvs],
                ['Employer users missing verified employer_id', $unverifiedEmployers],
            ]
        );

        return self::SUCCESS;
    }
}
