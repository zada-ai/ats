<?php

namespace App\Jobs;

use App\Mail\CandidateDocumentNotificationMail;
use App\Models\OutboxMessage;
use App\Services\Notifications\WhatsAppCloudClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class DispatchOutboxMessageJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $outboxMessageId,
        public readonly ?string $directPhone = null,
        public readonly ?string $directEmail = null,
        public readonly bool $directWhatsAppOptIn = true,
    ) {}

    public function handle(WhatsAppCloudClient $whatsApp): void
    {
        $msg = OutboxMessage::with('candidate')->find($this->outboxMessageId);
        if (! $msg || in_array($msg->status, ['Delivered', 'Skipped (Opt-out)'], true)) {
            return;
        }

        $msg->increment('attempts');
        $candidate = $msg->candidate;

        if ($msg->channel === 'WhatsApp') {
            $phone = $candidate?->phone ?? $this->directPhone;
            $optIn = $candidate ? (bool) $candidate->whatsapp_opt_in : $this->directWhatsAppOptIn;

            if (empty($phone) || ! $optIn) {
                $msg->update(['status' => 'Skipped (Opt-out)', 'last_error' => 'Recipient has not opted in to WhatsApp or phone is missing.']);

                return;
            }

            $res = $whatsApp->sendTemplate($phone, $msg->template_name, [$msg->payload_summary]);

            if ($res['delivered']) {
                $msg->update([
                    'status' => 'Delivered',
                    'provider_ref' => $res['provider_ref'],
                    'sent_at' => now(),
                    'last_error' => null,
                ]);
            } elseif ($res['pending_config']) {
                $msg->update([
                    'status' => 'Pending Configuration',
                    'last_error' => $res['error'],
                ]);
            } else {
                $msg->update([
                    'status' => 'Failed',
                    'last_error' => $res['error'],
                ]);
                throw new \RuntimeException($res['error'] ?? 'WhatsApp delivery failed.');
            }

            return;
        }

        // Email channel
        $email = $candidate?->email ?? $this->directEmail;
        if (empty($email)) {
            $msg->update(['status' => 'Failed', 'last_error' => 'Recipient email address is missing.']);

            return;
        }

        $mailer = (string) config('mail.default', 'log');
        if (app()->isProduction() && in_array($mailer, ['log', 'array'], true)) {
            $msg->update([
                'status' => 'Pending Configuration',
                'last_error' => 'Production SMTP/SES mailer is not configured.',
            ]);

            return;
        }

        try {
            Mail::to($email)->send(
                new CandidateDocumentNotificationMail(
                    'Foreign Recruit — Document Update',
                    $msg->payload_summary
                )
            );
            $msg->update([
                'status' => in_array($mailer, ['log', 'array'], true) ? 'Pending Configuration' : 'Delivered',
                'sent_at' => in_array($mailer, ['log', 'array'], true) ? null : now(),
                'last_error' => in_array($mailer, ['log', 'array'], true) ? "Mailer '{$mailer}' is local/log only." : null,
            ]);
        } catch (\Throwable $e) {
            $msg->update(['status' => 'Failed', 'last_error' => $e->getMessage()]);
            throw $e;
        }
    }
}
