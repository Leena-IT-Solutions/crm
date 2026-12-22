<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\MessageLog;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CrmAlertNotification;
use App\Services\ClientScoringService;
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
    public function handle(Request $request, ClientScoringService $scoring): JsonResponse
    {
        $payload = $request->all();
        Log::info('CRM WhatsApp Webhook Event', ['payload' => $payload]);

        $entries = (array) ($payload['entry'] ?? []);
        foreach ($entries as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = (array) ($change['value'] ?? []);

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
                            }
                            $log->update($updates);
                        }
                    }
                }

                // 2. Log inbound WhatsApp replies into Client Communications
                foreach ((array) ($value['messages'] ?? []) as $msg) {
                    $from = $msg['from'] ?? null;
                    $text = $msg['text']['body']
                        ?? $msg['button']['text']
                        ?? $msg['interactive']['button_reply']['title']
                        ?? '[Media / Interactive WhatsApp Reply]';

                    if (! $from) {
                        continue;
                    }

                    $client = Client::findByAnyPhone($from);
                    if ($client) {
                        $client->communications()->create([
                            'user_id' => $client->assigned_to,
                            'channel' => 'whatsapp',
                            'direction' => 'inbound',
                            'summary' => $text,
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
                }
            }
        }

        return response()->json(['status' => 'EVENT_RECEIVED']);
    }
}
