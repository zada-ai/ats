<?php

namespace App\Console\Commands;

use App\Models\CandidateDocument;
use App\Models\DocumentVerificationLog;
use App\Services\Notifications\NotificationDispatcher;
use Illuminate\Console\Command;

class CheckDocumentExpiries extends Command
{
    protected $signature = 'ats:check-document-expiries';

    protected $description = 'Mark expired candidate documents and dispatch 30/60/90-day renewal reminders.';

    public function handle(NotificationDispatcher $dispatcher): int
    {
        $today = now()->startOfDay();
        $expiredCount = 0;
        $warnedCount = 0;

        // 1. Mark expired documents
        $expiredDocs = CandidateDocument::with('candidate')
            ->where('is_current', true)
            ->whereNotNull('expiry_date')
            ->where('expiry_date', '<', $today)
            ->whereNotIn('verification_status', ['Expired', 'Rejected'])
            ->get();

        foreach ($expiredDocs as $doc) {
            $old = $doc->verification_status;
            $doc->update([
                'verification_status' => 'Expired',
                'expiry_notified_at' => now(),
            ]);

            DocumentVerificationLog::create([
                'candidate_document_id' => $doc->id,
                'actor_id' => null,
                'actor_role' => 'Expiry Scheduler',
                'from_status' => $old,
                'to_status' => 'Expired',
                'notes' => "Document expired on {$doc->expiry_date->format('Y-m-d')}.",
            ]);

            if ($doc->candidate) {
                $dispatcher->queueCandidateNotification(
                    $doc->candidate,
                    'document_expired_alert',
                    "Your {$doc->doc_type} expired on {$doc->expiry_date->format('Y-m-d')}. Please upload a renewed document."
                );
            }
            $expiredCount++;
        }

        // 2. Warn for documents expiring within 30 / 60 / 90 days (not yet notified in last 25 days)
        $warningCutoff = $today->copy()->addDays(90);
        $expiringSoon = CandidateDocument::with('candidate')
            ->where('is_current', true)
            ->whereNotNull('expiry_date')
            ->whereBetween('expiry_date', [$today, $warningCutoff])
            ->whereNotIn('verification_status', ['Expired', 'Rejected'])
            ->where(fn ($q) => $q->whereNull('expiry_notified_at')->orWhere('expiry_notified_at', '<', now()->subDays(25)))
            ->get();

        foreach ($expiringSoon as $doc) {
            $daysLeft = (int) $today->diffInDays($doc->expiry_date);
            $bucket = $daysLeft <= 30 ? 30 : ($daysLeft <= 60 ? 60 : 90);

            $doc->update(['expiry_notified_at' => now()]);

            if ($doc->candidate) {
                $dispatcher->queueCandidateNotification(
                    $doc->candidate,
                    'document_expiry_warning',
                    "Your {$doc->doc_type} expires within {$bucket} days ({$doc->expiry_date->format('Y-m-d')}). Please renew soon."
                );
            }
            $warnedCount++;
        }

        $this->info("Expired: {$expiredCount}, Expiring-soon reminders queued: {$warnedCount}");

        return self::SUCCESS;
    }
}
