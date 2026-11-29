<?php

namespace App\Services;

use App\Models\Campaign;
use App\Models\Client;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class MessagingService
{
    public function renderTemplate(string $body, Client $client, ?User $executive = null): string
    {
        $execName = $executive?->name
            ?? $client->assignee?->name
            ?? config('app.name', 'CRM Team');

        $replacements = [
            '{name}' => $client->name ?: 'Valued Client',
            '{company}' => $client->company ?: ($client->name ?: 'your organization'),
            '{mobile}' => $client->mobile ?: '',
            '{city}' => $client->city ?: '',
            '{executive}' => $execName,
        ];

        return strtr($body, $replacements);
    }

    public function sendToClient(
        Client $client,
        string $channel,
        string $body,
        ?MessageTemplate $template = null,
        ?User $sender = null,
        ?Campaign $campaign = null,
        bool $logCommunication = true
    ): MessageLog {
        $to = $channel === 'whatsapp' ? $client->whatsapp_phone : $client->mobile;
        $renderedBody = $this->renderTemplate($body, $client, $sender);

        $log = MessageLog::create([
            'campaign_id' => $campaign?->id,
            'client_id' => $client->id,
            'template_id' => $template?->id,
            'sent_by' => $sender?->id,
            'channel' => $channel,
            'to' => (string) $to,
            'body' => $renderedBody,
            'status' => 'queued',
        ]);

        if ($client->do_not_contact) {
            $log->update([
                'status' => 'failed',
                'error_message' => 'Skipped: Client is marked Do Not Contact.',
            ]);

            return $log;
        }

        try {
            if ($channel === 'whatsapp') {
                $result = $this->dispatchWhatsApp($to, $renderedBody, $template, $client);
            } else {
                $result = $this->dispatchSms($to, $renderedBody, $template);
            }

            $log->update([
                'status' => $result['success'] ? 'sent' : 'failed',
                'provider' => $result['provider'],
                'provider_message_id' => $result['message_id'] ?? null,
                'error_message' => $result['error'] ?? null,
                'sent_at' => $result['success'] ? now() : null,
            ]);

            if ($result['success'] && $logCommunication) {
                $client->communications()->create([
                    'user_id' => $sender?->id,
                    'channel' => $channel,
                    'direction' => 'outbound',
                    'summary' => $renderedBody,
                    'outcome' => 'message_sent',
                    'communicated_at' => now(),
                ]);
                $client->updateQuietly(['last_contacted_at' => now()]);
            }
        } catch (\Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);
        }

        return $log->refresh();
    }

    protected function dispatchSms(string $to, string $body, ?MessageTemplate $template = null): array
    {
        $provider = strtolower((string) (Setting::get('sms_provider') ?: config('services.sms.provider', 'log')));

        if ($provider === 'msg91') {
            $authKey = Setting::get('msg91_auth_key') ?: config('services.sms.msg91_auth_key');
            $senderId = Setting::get('sms_sender_id') ?: config('services.sms.sender_id', 'CRMSMS');
            $dltTemplateId = $template?->provider_template_id ?: (Setting::get('msg91_default_template_id') ?: config('services.sms.msg91_default_template_id'));

            if (! $authKey) {
                return ['success' => false, 'provider' => 'msg91', 'error' => 'MSG91 auth key not configured in Settings.'];
            }

            $digits = strlen($to) === 10 ? '91' . $to : $to;
            $response = Http::withHeaders(['authkey' => $authKey])
                ->post('https://control.msg91.com/api/v5/flow/', [
                    'template_id' => $dltTemplateId,
                    'sender' => $senderId,
                    'mobiles' => $digits,
                    'message' => $body,
                ]);

            return [
                'success' => $response->successful(),
                'provider' => 'msg91',
                'message_id' => $response->json('request_id') ?? $response->json('message'),
                'error' => $response->successful() ? null : $response->body(),
            ];
        }

        if ($provider === 'fast2sms') {
            $apiKey = Setting::get('fast2sms_api_key') ?: config('services.sms.fast2sms_api_key');
            if (! $apiKey) {
                return ['success' => false, 'provider' => 'fast2sms', 'error' => 'Fast2SMS API key not configured in Settings.'];
            }

            $tenDigit = strlen($to) === 12 && str_starts_with($to, '91') ? substr($to, 2) : $to;
            $response = Http::withHeaders(['authorization' => $apiKey])
                ->post('https://www.fast2sms.com/dev/bulkV2', [
                    'route' => 'q',
                    'message' => $body,
                    'language' => 'english',
                    'numbers' => $tenDigit,
                ]);

            return [
                'success' => $response->successful() && $response->json('return') === true,
                'provider' => 'fast2sms',
                'message_id' => $response->json('request_id'),
                'error' => $response->successful() ? null : $response->body(),
            ];
        }

        // Default Sandbox / Log driver
        $msgId = 'sim_sms_' . Str::lower(Str::random(12));
        Log::info('CRM SMS Sandbox Dispatch', ['to' => $to, 'body' => $body, 'id' => $msgId]);

        return [
            'success' => true,
            'provider' => 'log',
            'message_id' => $msgId,
        ];
    }

    protected function dispatchWhatsApp(string $to, string $body, ?MessageTemplate $template, Client $client): array
    {
        $provider = strtolower((string) (Setting::get('whatsapp_provider') ?: config('services.whatsapp.provider', 'log')));

        if ($provider === 'meta_cloud') {
            $phoneNumberId = Setting::get('whatsapp_phone_number_id') ?: config('services.whatsapp.phone_number_id');
            $accessToken = Setting::get('whatsapp_access_token') ?: config('services.whatsapp.access_token');

            if (! $phoneNumberId || ! $accessToken) {
                return ['success' => false, 'provider' => 'meta_cloud', 'error' => 'Meta WhatsApp Cloud API credentials missing in Settings.'];
            }

            $endpoint = "https://graph.facebook.com/v21.0/{$phoneNumberId}/messages";

            if ($template?->provider_template_id) {
                $payload = [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'template',
                    'template' => [
                        'name' => $template->provider_template_id,
                        'language' => ['code' => $template->language_code ?: 'en'],
                        'components' => [
                            [
                                'type' => 'body',
                                'parameters' => [
                                    ['type' => 'text', 'text' => $client->name],
                                ],
                            ],
                        ],
                    ],
                ];
            } else {
                $payload = [
                    'messaging_product' => 'whatsapp',
                    'to' => $to,
                    'type' => 'text',
                    'text' => ['preview_url' => false, 'body' => $body],
                ];
            }

            $response = Http::withToken($accessToken)->post($endpoint, $payload);

            return [
                'success' => $response->successful(),
                'provider' => 'meta_cloud',
                'message_id' => $response->json('messages.0.id'),
                'error' => $response->successful() ? null : $response->body(),
            ];
        }

        $msgId = 'sim_wa_' . Str::lower(Str::random(12));
        Log::info('CRM WhatsApp Sandbox Dispatch', ['to' => $to, 'body' => $body, 'id' => $msgId]);

        return [
            'success' => true,
            'provider' => 'log',
            'message_id' => $msgId,
        ];
    }
}
