<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TurfOnboardingBridgeService
{
    public function platformBaseUrl(): string
    {
        $url = trim((string) Setting::get('turf_platform_url', 'https://turf.infoleena.com'));

        return rtrim($url !== '' ? $url : 'https://turf.infoleena.com', '/');
    }

    public function bridgeKey(): string
    {
        return (string) Setting::get('crm_intake_api_key', 'lits_crm_intake_2026');
    }

    protected function whatsappCredentialsPayload(): array
    {
        $provider = strtolower((string) Setting::get('whatsapp_provider', 'log'));
        if ($provider !== 'meta_cloud') {
            return [];
        }

        return array_filter([
            'whatsapp_phone_number_id' => trim((string) Setting::get('whatsapp_phone_number_id', '')),
            'whatsapp_access_token' => trim((string) Setting::get('whatsapp_access_token', '')),
        ]);
    }

    /**
     * Trigger the Multi-Language WhatsApp Turf Onboarding Bot for a CRM Client.
     */
    public function triggerInvite(Client $client, ?string $language = null, bool $useTemplateFirst = false): array
    {
        $mobile = $client->whatsapp_number ?: $client->mobile;
        if (! $mobile) {
            return ['ok' => false, 'message' => 'Client has no mobile or WhatsApp number.'];
        }

        $endpoint = $this->platformBaseUrl().'/api/webhooks/whatsapp-onboarding/invite';
        $templateName = trim((string) Setting::get('whatsapp_onboarding_template', ''));
        if ($templateName === 'turf_partner_welcome') {
            // Let TurfBooking pick its APPROVED UTILITY template (turf_account_verification) automatically to avoid #131049 marketing caps
            $templateName = '';
        }

        try {
            $payload = array_merge($this->whatsappCredentialsPayload(), [
                'mobile' => $mobile,
                'name' => $client->name,
                'language' => $language,
                'use_template_first' => $useTemplateFirst,
                'template_name' => $templateName !== '' ? $templateName : null,
            ]);

            $res = Http::withHeaders([
                'X-CRM-Webhook-Key' => $this->bridgeKey(),
                'Accept' => 'application/json',
            ])->timeout(12)->post($endpoint, $payload);

            $json = $res->json() ?? [];
            $ok = $res->successful() && ! empty($json['ok']);

            if ($ok) {
                $client->communications()->create([
                    'user_id' => Auth::id() ?? $client->assigned_to,
                    'channel' => 'whatsapp',
                    'direction' => 'outbound',
                    'summary' => 'Triggered Multi-Language WhatsApp Turf Onboarding Bot'.($language ? " ({$language})" : ''),
                    'outcome' => 'message_sent',
                    'communicated_at' => now(),
                ]);
                $client->updateQuietly(['last_contacted_at' => now()]);
            }

            return [
                'ok' => $ok,
                'message' => $json['message'] ?? ($ok ? 'WhatsApp Turf Onboarding started.' : 'Failed to trigger WhatsApp onboarding (HTTP '.$res->status().').'),
            ];
        } catch (\Throwable $e) {
            Log::warning('CRM -> TurfBooking WhatsApp Onboarding invite failed: '.$e->getMessage());

            return [
                'ok' => false,
                'message' => 'Connection error reaching TurfBooking platform: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Determine whether an inbound WhatsApp message should be routed to TurfBooking's Multi-Language Onboarding Bot.
     */
    public function shouldRouteToTurfOnboarding(array $msg, ?Client $client = null): bool
    {
        // Route all messages from clients tagged with the "Turf Booking" category
        if ($client && $client->categories()->where('name', 'Turf Booking')->exists()) {
            return true;
        }

        $type = strtolower((string) ($msg['type'] ?? 'text'));
        if (in_array($type, ['interactive', 'button'], true)) {
            $id = strtolower((string) (
                $msg['interactive']['list_reply']['id']
                ?? $msg['interactive']['button_reply']['id']
                ?? $msg['button']['payload']
                ?? ''
            ));
            if (
                str_starts_with($id, 'lang_')
                || str_starts_with($id, 'surf_')
                || str_starts_with($id, 'hrs_')
                || str_starts_with($id, 'cmd_')
                || str_starts_with($id, 'edit_')
                || str_starts_with($id, 'menu_')
                || str_starts_with($id, 'pick_turf_')
                || in_array($id, ['use_suggested_name', 'keep_current_name'], true)
            ) {
                return true;
            }
        }

        $text = strtolower(trim((string) (
            $msg['text']['body']
            ?? $msg['button']['text']
            ?? $msg['interactive']['button_reply']['title']
            ?? $msg['interactive']['list_reply']['title']
            ?? ''
        )));

        foreach (['turf', 'onboard', 'confirm venue details', 'main menu', 'update turf', 'edit turf', 'manage turf', 'box cricket', 'register turf', 'list turf', 'start in english', 'हिन्दी में शुरू', 'मराठीत सुरू', 'choose language', 'टर्फ', 'बॉक्स क्रिकेट', 'ટર્ફ'] as $kw) {
            if ($text !== '' && str_contains($text, $kw)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Forward an inbound WhatsApp message payload to TurfBooking's Multi-Language Onboarding Bot.
     */
    public function forwardInboundMessage(array $msg, ?string $profileName = null, bool $onlyIfActiveOrTrigger = false): bool
    {
        $endpoint = $this->platformBaseUrl().'/api/webhooks/whatsapp-onboarding';
        if ($profileName && empty($msg['profile_name'])) {
            $msg['profile_name'] = $profileName;
        }

        try {
            $res = Http::withHeaders([
                'X-CRM-Webhook-Key' => $this->bridgeKey(),
                'Accept' => 'application/json',
            ])->timeout(15)->post($endpoint, array_merge($this->whatsappCredentialsPayload(), [
                'only_if_active_or_trigger' => $onlyIfActiveOrTrigger,
                'payload' => $msg,
            ]));

            return $res->successful();
        } catch (\Throwable $e) {
            Log::warning('CRM -> TurfBooking WhatsApp webhook forward failed: '.$e->getMessage());

            return false;
        }
    }
}
