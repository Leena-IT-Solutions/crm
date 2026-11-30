<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\ClientStatus;
use App\Models\FollowUp;
use App\Models\Setting;
use App\Models\User;
use App\Services\ClientScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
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
     * Supports:
     * 1. Native Meta `leadgen` webhook (fetches lead details from Graph API using leadgen_id)
     * 2. Direct `field_data` inside webhook change value (or Meta Test Tool / Zapier / Make)
     * 3. Flat JSON lead object
     */
    public function handle(Request $request, ClientScoringService $scoring): JsonResponse
    {
        $payload = $request->all();
        Log::info('CRM Facebook Lead Ads Webhook Received', ['payload' => $payload]);

        $createdOrUpdated = 0;

        // Case 1 & 2: Standard Meta Graph Webhook { object: 'page', entry: [ { changes: [ { field: 'leadgen', value: ... } ] } ] }
        if (! empty($payload['entry']) && is_array($payload['entry'])) {
            foreach ($payload['entry'] as $entry) {
                foreach ((array) ($entry['changes'] ?? []) as $change) {
                    $value = (array) ($change['value'] ?? []);
                    $leadgenId = $value['leadgen_id'] ?? null;
                    $fieldData = $value['field_data'] ?? null;

                    if (is_array($fieldData) && ! empty($fieldData)) {
                        $parsed = $this->parseMetaFieldData($fieldData, $value);
                        if ($this->ingestLead($parsed, $scoring)) {
                            $createdOrUpdated++;
                        }
                    } elseif ($leadgenId) {
                        $fetched = $this->fetchLeadFromGraphApi((string) $leadgenId, $value);
                        if ($fetched && $this->ingestLead($fetched, $scoring)) {
                            $createdOrUpdated++;
                        }
                    }
                }
            }

            return response()->json([
                'status' => 'EVENT_RECEIVED',
                'processed' => $createdOrUpdated,
            ]);
        }

        // Case 3: Direct field_data at root or flat JSON payload
        if (! empty($payload['field_data']) && is_array($payload['field_data'])) {
            $parsed = $this->parseMetaFieldData($payload['field_data'], $payload);
            if ($this->ingestLead($parsed, $scoring)) {
                $createdOrUpdated++;
            }
        } elseif (! empty($payload['mobile']) || ! empty($payload['phone']) || ! empty($payload['phone_number'])) {
            if ($this->ingestLead($payload, $scoring)) {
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
    public function handleExternalIntake(Request $request, ClientScoringService $scoring): JsonResponse
    {
        $expectedKey = Setting::get('crm_intake_api_key', 'lits_crm_intake_2026');
        $providedKey = $request->header('X-CRM-Webhook-Key') ?: $request->input('webhook_key');

        if (! $expectedKey || ! hash_equals((string) $expectedKey, (string) $providedKey)) {
            return response()->json(['message' => 'Invalid CRM intake key'], 401);
        }

        $client = $this->ingestLead($request->all(), $scoring);
        if (! $client) {
            return response()->json(['message' => 'Valid mobile number is required to ingest lead.'], 422);
        }

        return response()->json([
            'status' => 'LEAD_INGESTED',
            'client_id' => $client->id,
        ], 201);
    }

    /**
     * Fetch full lead details from Meta Graph API using leadgen_id.
     */
    protected function fetchLeadFromGraphApi(string $leadgenId, array $metaContext = []): ?array
    {
        $token = Setting::get('facebook_page_access_token') ?: Setting::get('whatsapp_access_token');
        if (empty($token)) {
            Log::warning("CRM Facebook Lead Ads: leadgen_id {$leadgenId} received, but facebook_page_access_token is not set in Settings.");

            return null;
        }

        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->get("https://graph.facebook.com/v20.0/{$leadgenId}", [
                    'fields' => 'created_time,id,ad_id,form_id,field_data',
                ]);

            if ($response->successful()) {
                $data = $response->json();
                $fieldData = $data['field_data'] ?? [];
                if (is_array($fieldData)) {
                    return $this->parseMetaFieldData($fieldData, array_merge($metaContext, $data));
                }
            } else {
                Log::warning('CRM Facebook Lead Ads Graph API fetch failed', [
                    'leadgen_id' => $leadgenId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::error('CRM Facebook Lead Ads Graph API exception: '.$e->getMessage());
        }

        return null;
    }

    /**
     * Convert Meta's field_data array ([ ['name' => 'full_name', 'values' => ['...']], ... ])
     * into a normalized associative array for lead ingestion.
     */
    protected function parseMetaFieldData(array $fieldData, array $context = []): array
    {
        $flat = [];
        $extraAnswers = [];
        $leadgenId = (string) ($context['leadgen_id'] ?? $context['id'] ?? '');

        foreach ($fieldData as $field) {
            $key = strtolower(trim((string) ($field['name'] ?? '')));
            $values = (array) ($field['values'] ?? []);
            $val = trim((string) ($values[0] ?? ''));
            if ($key === '' || $val === '') {
                continue;
            }

            $flat[$key] = $val;

            if (in_array($key, ['full_name', 'name', 'first_name', 'last_name', 'phone_number', 'phone', 'mobile', 'whatsapp_number', 'email', 'city', 'state', 'street_address', 'zip_code', 'post_code'], true)) {
                continue;
            }

            // Capture custom qualifying questions (e.g. Turf Name, Do you own a turf?)
            $humanKey = ucwords(str_replace(['_', '-'], ' ', $key));
            $extraAnswers[] = "{$humanKey}: {$val}";
        }

        $name = $flat['full_name']
            ?? $flat['name']
            ?? trim(($flat['first_name'] ?? '').' '.($flat['last_name'] ?? ''))
            ?: 'Facebook Turf Lead';

        if (str_contains(strtolower($name), 'test lead: dummy data')) {
            $shortId = $leadgenId !== '' ? substr(preg_replace('/\D/', '', $leadgenId), -4) : rand(1000, 9999);
            $name = "Meta Test Turf Lead #{$shortId}";
        }

        $phone = $flat['phone_number'] ?? $flat['phone'] ?? $flat['mobile'] ?? $flat['whatsapp_number'] ?? null;
        if (! $phone) {
            foreach ($flat as $k => $v) {
                if (str_contains($k, 'phone') || str_contains($k, 'mobile') || str_contains($k, 'whatsapp') || str_contains($k, 'contact_number')) {
                    $phone = $v;
                    break;
                }
            }
        }

        // Meta Lead Ads Testing Tool one-click "Create lead" sends "<test lead: dummy data for phone_number>" with no digits
        $normalizedPhone = Client::normalizePhone($phone ? (string) $phone : null);
        if ((! $normalizedPhone || strlen($normalizedPhone) < 10) && ($leadgenId !== '' || ! empty($flat))) {
            $idDigits = preg_replace('/\D/', '', $leadgenId);
            $normalizedPhone = '99'.str_pad(substr($idDigits ?: (string) time(), -8), 8, '0', STR_PAD_LEFT);
            $extraAnswers[] = 'Note: Meta Test Lead placeholder phone generated (use Preview Form in Testing Tool to test real phone numbers)';
        }

        $email = $flat['email'] ?? null;
        if ($email && str_contains(strtolower($email), 'test lead: dummy data')) {
            $email = 'testlead@turf.infoleena.com';
        }

        $city = $flat['city'] ?? null;
        if ($city && str_contains(strtolower($city), 'test lead: dummy data')) {
            $city = 'Mumbai';
        }

        $state = $flat['state'] ?? null;

        // Check if any custom question contains the turf/company name
        $company = $flat['company_name'] ?? $flat['company'] ?? $flat['turf_name'] ?? null;
        foreach ($flat as $k => $v) {
            if (! $company && (str_contains($k, 'turf_name') || str_contains($k, 'venue_name') || str_contains($k, 'what_is_your_turf'))) {
                $company = $v;
            }
        }
        if ($company && str_contains(strtolower($company), 'test lead: dummy data')) {
            $company = 'Meta Test Turf Arena';
        }

        if (! empty($context['ad_name'])) {
            $extraAnswers[] = 'Ad: '.$context['ad_name'];
        }
        if (! empty($context['campaign_name'])) {
            $extraAnswers[] = 'Campaign: '.$context['campaign_name'];
        }
        if ($leadgenId !== '') {
            $extraAnswers[] = 'Meta Lead ID: '.$leadgenId;
        }

        return [
            'name' => $name,
            'mobile' => $normalizedPhone ?: $phone,
            'email' => $email,
            'city' => $city,
            'state' => $state,
            'company' => $company,
            'source' => 'Facebook Lead Ads',
            'category' => Setting::get('facebook_leads_default_category', 'Turf Booking'),
            'notes' => implode("\n", $extraAnswers),
        ];
    }

    /**
     * Create or update the Client in CRM, attach Category & Source, log Communication,
     * and schedule an immediate Follow-Up task.
     */
    protected function ingestLead(array $data, ClientScoringService $scoring): ?Client
    {
        $rawPhone = $data['mobile'] ?? $data['phone'] ?? $data['phone_number'] ?? null;
        $mobile = Client::normalizePhone($rawPhone ? (string) $rawPhone : null);

        if (! $mobile || strlen($mobile) < 10) {
            return null;
        }

        $name = trim((string) ($data['name'] ?? $data['full_name'] ?? 'Turf Owner Lead')) ?: 'Turf Owner Lead';
        $email = ! empty($data['email']) ? strtolower(trim((string) $data['email'])) : null;
        $company = ! empty($data['company']) ? trim((string) $data['company']) : null;
        $city = ! empty($data['city']) ? trim((string) $data['city']) : null;
        $state = ! empty($data['state']) ? trim((string) $data['state']) : null;
        $sourceName = trim((string) ($data['source'] ?? 'Facebook Lead Ads')) ?: 'Facebook Lead Ads';
        $categoryName = trim((string) ($data['category'] ?? Setting::get('facebook_leads_default_category', 'Turf Booking'))) ?: 'Turf Booking';
        $notes = trim((string) ($data['notes'] ?? ''));

        $source = ClientSource::firstOrCreate(
            ['name' => $sourceName],
            ['color' => '#3b82f6', 'is_active' => true]
        );

        $category = ClientCategory::firstOrCreate(
            ['name' => $categoryName],
            ['color' => '#10b981', 'description' => 'Turf Booking Platform Leads & Turf Owners', 'is_active' => true]
        );

        $defaultStatus = ClientStatus::where('is_default', true)->first()
            ?? ClientStatus::orderBy('sort_order')->first()
            ?? ClientStatus::firstOrCreate(
                ['name' => 'New Lead'],
                ['color' => '#6366f1', 'segment_type' => 'pipeline', 'sort_order' => 1, 'is_default' => true, 'is_active' => true]
            );

        $assigneeId = User::where('is_active', true)
            ->orderByRaw("CASE WHEN role = 'admin' THEN 0 WHEN role = 'manager' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->value('id');

        $client = Client::findByAnyPhone($mobile);

        if ($client) {
            if ($client->trashed()) {
                $client->restore();
            }

            $client->fill(array_filter([
                'company' => $client->company ?: $company,
                'email' => $client->email ?: $email,
                'city' => $client->city ?: $city,
                'state' => $client->state ?: $state,
                'whatsapp_number' => $client->whatsapp_number ?: $mobile,
            ]));

            if ($notes !== '') {
                $client->notes = trim(($client->notes ? $client->notes."\n\n" : '')."[{$sourceName} ".now()->format('d M Y H:i')."]\n".$notes);
            }
            $client->save();
        } else {
            $client = Client::create([
                'name' => $name,
                'company' => $company,
                'mobile' => $mobile,
                'whatsapp_number' => $mobile,
                'email' => $email,
                'city' => $city,
                'state' => $state,
                'source_id' => $source->id,
                'status_id' => $defaultStatus->id,
                'assigned_to' => $assigneeId,
                'created_by' => $assigneeId,
                'interest_rating' => 8,
                'notes' => $notes !== '' ? "[{$sourceName} ".now()->format('d M Y H:i')."]\n".$notes : null,
            ]);
        }

        // Attach Turf Booking category without removing existing categories
        $client->categories()->syncWithoutDetaching([
            $category->id => ['is_primary' => $client->categories()->count() === 0],
        ]);

        // Log an inbound communication entry
        $summaryText = "New lead received via {$sourceName}"
            .($company ? " (Venue: {$company})" : '')
            .($notes !== '' ? " — {$notes}" : '');

        $comm = $client->communications()->create([
            'user_id' => $client->assigned_to ?? $assigneeId,
            'channel' => 'other',
            'direction' => 'inbound',
            'summary' => mb_strimwidth($summaryText, 0, 1000, '…'),
            'outcome' => 'interested',
            'interest_rating_snapshot' => 8,
            'communicated_at' => now(),
        ]);

        // Create an immediate follow-up task if the client doesn't already have a pending one today
        $hasPendingFollowUp = FollowUp::where('client_id', $client->id)
            ->where('status', 'pending')
            ->exists();

        if (! $hasPendingFollowUp) {
            FollowUp::create([
                'client_id' => $client->id,
                'user_id' => $client->assigned_to ?? $assigneeId,
                'created_by' => $client->assigned_to ?? $assigneeId,
                'communication_id' => $comm->id,
                'due_at' => now()->addMinutes(30),
                'channel' => 'call',
                'purpose' => "Call / WhatsApp new {$sourceName} lead".($company ? " ({$company})" : ''),
                'status' => 'pending',
                'remarks' => $notes !== '' ? mb_strimwidth($notes, 0, 500, '…') : null,
            ]);
        }

        $scoring->recalculate($client);

        return $client;
    }
}
