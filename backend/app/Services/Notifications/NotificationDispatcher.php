<?php

namespace App\Services\Notifications;

use App\Jobs\DispatchOutboxMessageJob;
use App\Models\Candidate;
use App\Models\OutboxMessage;
use Illuminate\Support\Str;

class NotificationDispatcher
{
    public function queueCandidateNotification(
        Candidate $candidate,
        string $templateName,
        string $summary,
        ?string $preferredChannel = null,
    ): OutboxMessage {
        $channel = $preferredChannel ?? ($candidate->whatsapp_opt_in ? 'WhatsApp' : 'Email');

        // Enforce WhatsApp opt-in strictly
        if ($channel === 'WhatsApp' && ! $candidate->whatsapp_opt_in) {
            if (! empty($candidate->email)) {
                $channel = 'Email';
            } else {
                return OutboxMessage::create([
                    'candidate_id' => $candidate->id,
                    'event_id' => 'EVT-SKIP-'.strtoupper(Str::random(6)),
                    'channel' => 'WhatsApp',
                    'category' => 'utility',
                    'recipient_masked' => $candidate->phone,
                    'template_name' => $templateName,
                    'payload_summary' => $summary,
                    'status' => 'Skipped (Opt-out)',
                    'cost_pkr' => 0,
                ]);
            }
        }

        $recipientMasked = $channel === 'Email'
            ? ($candidate->email ? '***@'.(explode('@', $candidate->email)[1] ?? 'example') : 'no-email')
            : $candidate->phone;

        $msg = OutboxMessage::create([
            'candidate_id' => $candidate->id,
            'event_id' => 'EVT-DOC-'.strtoupper(Str::random(6)),
            'channel' => $channel,
            'category' => 'utility',
            'recipient_masked' => $recipientMasked,
            'template_name' => $templateName,
            'payload_summary' => $summary,
            'status' => 'Queued',
            'cost_pkr' => $channel === 'WhatsApp' ? 4.20 : 0.03,
        ]);

        DispatchOutboxMessageJob::dispatch($msg->id);

        return $msg;
    }

    public function queueDirectNotification(
        string $channel,
        string $recipientMasked,
        ?string $rawPhone,
        ?string $rawEmail,
        string $templateName,
        string $summary,
        bool $whatsappOptIn = true,
        string $eventPrefix = 'EVT-CV-',
    ): OutboxMessage {
        $resolvedChannel = $channel === 'Phone Call' ? 'WhatsApp' : $channel;

        if ($resolvedChannel === 'WhatsApp' && ! $whatsappOptIn) {
            if (! empty($rawEmail)) {
                $resolvedChannel = 'Email';
            } else {
                return OutboxMessage::create([
                    'event_id' => 'EVT-SKIP-'.strtoupper(Str::random(6)),
                    'channel' => 'WhatsApp',
                    'category' => 'utility',
                    'recipient_masked' => $recipientMasked,
                    'template_name' => $templateName,
                    'payload_summary' => $summary,
                    'status' => 'Skipped (Opt-out)',
                    'cost_pkr' => 0,
                ]);
            }
        }

        $msg = OutboxMessage::create([
            'event_id' => $eventPrefix.strtoupper(Str::random(6)),
            'channel' => $resolvedChannel,
            'category' => 'utility',
            'recipient_masked' => $recipientMasked,
            'template_name' => $templateName,
            'payload_summary' => $summary,
            'status' => 'Queued',
            'cost_pkr' => $resolvedChannel === 'WhatsApp' ? 4.20 : 0.03,
        ]);

        DispatchOutboxMessageJob::dispatch($msg->id, $rawPhone, $rawEmail, $whatsappOptIn);

        return $msg;
    }
}
