<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\MessageLog;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CrmAlertNotification;
use App\Services\ClientScoringService;
use App\Services\FacebookLeadSyncService;
use App\Services\TurfOnboardingBridgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    /**
     * Verify Meta WhatsApp Cloud API Webhook (GET).
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        $expectedToken = Setting::get('whatsapp_verify_token') ?: config('services.whatsapp.verify_token', 'crm_meta_verify_2026');

        if ($mode === 'subscribe' && $token === $expectedToken) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden: Invalid verification token', 403);
    }

    /**
     * Handle Meta WhatsApp status receipts & inbound client replies (POST).
     */
    public function handle(
        Request $request,
        ClientScoringService $scoring,
        TurfOnboardingBridgeService $turfBridge,
        FacebookLeadSyncService $leadSync
    ): JsonResponse {
        $payload = $request->all();
        Log::info('CRM WhatsApp Webhook Event', ['payload' => $payload]);

        $entries = (array) ($payload['entry'] ?? []);
        foreach ($entries as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);

                // Map contacts profile names by wa_id
                $profileNames = [];
                foreach ((array) ($value['contacts'] ?? []) as $contact) {
                    $waId = (string) ($contact['wa_id'] ?? '');
                    $pName = trim((string) ($contact['profile']['name'] ?? ''));
                    if ($waId !== '' && $pName !== '') {
                        $profileNames[$waId] = $pName;
                    }
                }

                // 1. Update delivery/read statuses
                foreach ((array) ($value['statuses'] ?? []) as $statusItem) {
                    $wamid = $statusItem['id'] ?? null;
                    $state = $statusItem['status'] ?? null; // sent, delivered, read, failed
                    if ($wamid && $state) {
                        $log = MessageLog::where('provider_message_id', $wamid)->first();
                        if ($log) {
                            $updates = ['status' => $state];
                            if ($state === 'delivered') {
                                $updates['delivered_at'] = now();
                            } elseif ($state === 'read') {
                                $updates['read_at'] = now();
                            } elseif ($state === 'failed') {
                                $errObj = $statusItem['errors'][0] ?? [];
                                $updates['error_message'] = trim(($errObj['code'] ?? '').' '.($errObj['title'] ?? '').': '.($errObj['error_data']['details'] ?? ''));
                            }
                            $log->update($updates);
                        }
                    }

                    if ($state === 'failed') {
                        $turfBridge->forwardInboundMessage(['entry' => [['changes' => [['value' => ['statuses' => [$statusItem]]]]]]]);
                    }
                }

                // 2. Log inbound WhatsApp replies into Client Communications & forward Turf Onboarding replies
                foreach ((array) ($value['messages'] ?? []) as $msg) {
                    $from = (string) ($msg['from'] ?? '');
                    if ($from === '') {
                        continue;
                    }

                    $profileName = $profileNames[$from] ?? null;
                    $type = strtolower((string) ($msg['type'] ?? 'text'));
                    $text = $msg['text']['body']
                        ?? $msg['button']['text']
                        ?? $msg['interactive']['button_reply']['title']
                        ?? $msg['interactive']['list_reply']['title']
                        ?? ($type === 'location'
                            ? sprintf('[Shared Location Pin: %s, %s]', $msg['location']['latitude'] ?? '', $msg['location']['longitude'] ?? '')
                            : ($type === 'image' ? '[Sent Turf Photo via WhatsApp]' : '[Media / Interactive WhatsApp Reply]'));

                    $client = Client::findByAnyPhone($from);

                    // If an unknown Turf Owner texts our WhatsApp directly to onboard their turf, capture them in CRM first!
                    if (! $client && $turfBridge->shouldRouteToTurfOnboarding($msg, null)) {
                        $client = $leadSync->ingestLead([
                            'name' => $profileName ?: 'WhatsApp Turf Owner',
                            'mobile' => $from,
                            'source' => 'TurfBooking Platform — WhatsApp Direct',
                            'category' => 'Turf Booking',
                            'notes' => "Initiated WhatsApp Turf Onboarding directly: {$text}",
                        ]);
                    } elseif ($client) {
                        $client->communications()->create([
                            'user_id' => $client->assigned_to,
                            'channel' => 'whatsapp',
                            'direction' => 'inbound',
                            'summary' => (string) $text,
                            'outcome' => 'replied',
                            'communicated_at' => now(),
                        ]);
                        $scoring->recalculate($client);

                        $targets = $client->assigned_to
                            ? User::where('id', $client->assigned_to)->where('is_active', true)->get()
                            : User::whereIn('role', ['admin', 'manager'])->where('is_active', true)->get();

                        foreach ($targets as $targetUser) {
                            $targetUser->notify(CrmAlertNotification::whatsappReply($client, (string) $text));
                        }
                    }

                    // Bridge to TurfBooking's Multi-Language WhatsApp Onboarding Bot:
                    // Always forward so active sessions initiated directly on turf.infoleena.com also receive replies!
                    $isKnownTurfLead = $turfBridge->shouldRouteToTurfOnboarding($msg, $client);
                    $turfBridge->forwardInboundMessage($msg, $profileName ?: $client?->name, ! $isKnownTurfLead);
                }
            }
        }

        return response()->json(['status' => 'EVENT_RECEIVED']);
    }
}
