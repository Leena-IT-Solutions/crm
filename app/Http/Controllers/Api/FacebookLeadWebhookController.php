<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\FacebookLeadSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class FacebookLeadWebhookController extends Controller
{
    /**
     * Verify Meta Facebook Lead Ads Webhook (GET /api/webhooks/facebook-leads).
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        $expectedToken = Setting::get('facebook_leads_verify_token')
            ?: Setting::get('whatsapp_verify_token')
            ?: config('services.whatsapp.verify_token', 'crm_meta_verify_2026');

        if ($mode === 'subscribe' && $token === $expectedToken) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden: Invalid verification token', 403);
    }

    /**
     * Handle Meta Facebook Lead Ads webhook notifications (POST /api/webhooks/facebook-leads).
     */
    public function handle(Request $request, FacebookLeadSyncService $sync): JsonResponse
    {
        $payload = $request->all();
        Log::info('CRM Facebook Lead Ads Webhook Received', ['payload' => $payload]);

        $createdOrUpdated = 0;

        // Standard Meta Graph Webhook { object: 'page', entry: [ { changes: [ { field: 'leadgen', value: ... } ] } ] }
        if (! empty($payload['entry']) && is_array($payload['entry'])) {
            foreach ($payload['entry'] as $entry) {
                foreach ((array) ($entry['changes'] ?? []) as $change) {
                    $value = (array) ($change['value'] ?? []);
                    $leadgenId = $value['leadgen_id'] ?? null;
                    $fieldData = $value['field_data'] ?? null;

                    if (is_array($fieldData) && ! empty($fieldData)) {
                        $parsed = $sync->parseMetaFieldData($fieldData, $value);
                        $client = $sync->ingestLead($parsed);
                        if ($client) {
                            $createdOrUpdated++;
                            $sync->recordEvent('webhook', 'ok', "Ingested lead {$client->name} ({$client->mobile}) from inline field_data.");
                        }
                    } elseif ($leadgenId) {
                        $fetched = $sync->fetchLeadFromGraphApi((string) $leadgenId, $value);
                        if ($fetched) {
                            $client = $sync->ingestLead($fetched);
                            if ($client) {
                                $createdOrUpdated++;
                                $sync->recordEvent('webhook', 'ok', "Ingested lead {$client->name} ({$client->mobile}) [Meta Lead ID: {$leadgenId}].");
                            }
                        }
                    }
                }
            }

            return response()->json([
                'status' => 'EVENT_RECEIVED',
                'processed' => $createdOrUpdated,
            ]);
        }

        // Direct field_data at root or flat JSON payload
        if (! empty($payload['field_data']) && is_array($payload['field_data'])) {
            $parsed = $sync->parseMetaFieldData($payload['field_data'], $payload);
            if ($sync->ingestLead($parsed)) {
                $createdOrUpdated++;
            }
        } elseif (! empty($payload['mobile']) || ! empty($payload['phone']) || ! empty($payload['phone_number'])) {
            if ($sync->ingestLead($payload)) {
                $createdOrUpdated++;
            }
        }

        return response()->json([
            'status' => 'EVENT_RECEIVED',
            'processed' => $createdOrUpdated,
        ]);
    }

    /**
     * Handle authenticated Website / Platform Lead Intake (POST /api/webhooks/lead-intake).
     * Used by turf.infoleena.com when a Turf Owner registers or submits a Contact inquiry.
     */
    public function handleExternalIntake(Request $request, FacebookLeadSyncService $sync): JsonResponse
    {
        $expectedKey = Setting::get('crm_intake_api_key', 'lits_crm_intake_2026');
        $providedKey = $request->header('X-CRM-Webhook-Key') ?: $request->input('webhook_key');

        if (! $expectedKey || ! hash_equals((string) $expectedKey, (string) $providedKey)) {
            return response()->json(['message' => 'Invalid CRM intake key'], 401);
        }

        $client = $sync->ingestLead($request->all());
        if (! $client) {
            return response()->json(['message' => 'Valid mobile number is required to ingest lead.'], 422);
        }

        return response()->json([
            'status' => 'LEAD_INGESTED',
            'client_id' => $client->id,
        ], 201);
    }
}
