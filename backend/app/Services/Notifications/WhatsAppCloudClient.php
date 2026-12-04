<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Http;

class WhatsAppCloudClient
{
    public function isConfigured(): bool
    {
        return (bool) config('ats.whatsapp.enabled')
            && ! empty(config('ats.whatsapp.phone_number_id'))
            && ! empty(config('ats.whatsapp.access_token'));
    }

    /**
     * Send a WhatsApp Cloud API template message.
     * Never fakes delivery when credentials are missing.
     *
     * @return array{delivered: bool, pending_config: bool, provider_ref: ?string, error: ?string}
     */
    public function sendTemplate(string $recipientPhone, string $templateName, array $bodyParams = []): array
    {
        if (! $this->isConfigured()) {
            return [
                'delivered' => false,
                'pending_config' => true,
                'provider_ref' => null,
                'error' => 'WhatsApp Cloud API credentials not configured.',
            ];
        }

        $baseUrl = rtrim((string) config('ats.whatsapp.api_url'), '/');
        $phoneId = (string) config('ats.whatsapp.phone_number_id');
        $token = (string) config('ats.whatsapp.access_token');
        $to = preg_replace('/\D/', '', $recipientPhone);

        $response = Http::withToken($token)
            ->timeout(15)
            ->post("{$baseUrl}/{$phoneId}/messages", [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'template',
                'template' => [
                    'name' => $templateName,
                    'language' => ['code' => 'en'],
                    'components' => $bodyParams ? [[
                        'type' => 'body',
                        'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], $bodyParams),
                    ]] : [],
                ],
            ]);

        if ($response->successful()) {
            return [
                'delivered' => true,
                'pending_config' => false,
                'provider_ref' => $response->json('messages.0.id'),
                'error' => null,
            ];
        }

        return [
            'delivered' => false,
            'pending_config' => false,
            'provider_ref' => null,
            'error' => 'HTTP '.$response->status().': '.($response->json('error.message') ?? 'Delivery failed'),
        ];
    }
}
