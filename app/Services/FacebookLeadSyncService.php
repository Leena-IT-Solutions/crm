<?php

namespace App\Services;

use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\ClientStatus;
use App\Models\FollowUp;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\CrmAlertNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FacebookLeadSyncService
{
    public function __construct(
        protected ClientScoringService $scoring
    ) {}

    /**
     * Exchange a short-lived Graph API Explorer User Token for a NEVER-EXPIRING Page Access Token,
     * subscribe the Page to `leadgen` webhooks, and persist credentials in Settings.
     */
    public function exchangeForPermanentPageToken(
        string $appId,
        string $appSecret,
        string $userToken,
        ?string $preferredPageIdOrName = null
    ): array {
        $appId = trim($appId);
        $appSecret = trim($appSecret);
        $userToken = trim($userToken);

        if ($appId === '' || $appSecret === '' || $userToken === '') {
            return [
                'ok' => false,
                'message' => 'Meta App ID, Meta App Secret, and a fresh User Access Token from Graph API Explorer are all required.',
            ];
        }

        try {
            // Step 1: Exchange short-lived User Token -> 60-day Long-Lived User Token
            $exchangeResponse = Http::timeout(15)->get('https://graph.facebook.com/v20.0/oauth/access_token', [
                'grant_type' => 'fb_exchange_token',
                'client_id' => $appId,
                'client_secret' => $appSecret,
                'fb_exchange_token' => $userToken,
            ]);

            if (! $exchangeResponse->successful() || empty($exchangeResponse->json('access_token'))) {
                $errMsg = $exchangeResponse->json('error.message') ?: $exchangeResponse->body();

                return [
                    'ok' => false,
                    'message' => 'Failed to exchange User Token: '.$errMsg.' (Make sure "User or Page" is set to "User Token" in Graph API Explorer before copying, and App ID / App Secret match that same Meta App.)',
                ];
            }

            $longLivedUserToken = (string) $exchangeResponse->json('access_token');

            // Step 2: Fetch Pages via /me/accounts using Long-Lived User Token -> yields NEVER-EXPIRING Page Tokens!
            $accountsResponse = Http::withToken($longLivedUserToken)
                ->timeout(15)
                ->get('https://graph.facebook.com/v20.0/me/accounts', [
                    'fields' => 'id,name,access_token,tasks',
                    'limit' => 100,
                ]);

            if (! $accountsResponse->successful()) {
                $errMsg = $accountsResponse->json('error.message') ?: $accountsResponse->body();

                return [
                    'ok' => false,
                    'message' => 'Exchanged User Token, but failed to fetch Pages (/me/accounts): '.$errMsg,
                ];
            }

            $pages = (array) $accountsResponse->json('data', []);
            if (empty($pages)) {
                return [
                    'ok' => false,
                    'message' => 'No Facebook Pages were returned by /me/accounts. Make sure your User Token has pages_show_list, pages_read_engagement, pages_manage_ads, pages_manage_metadata, and leads_retrieval permissions selected, and your Page was checked in the Facebook Login popup.',
                ];
            }

            $selectedPage = $this->pickTargetPage($pages, $preferredPageIdOrName);
            if (! $selectedPage || empty($selectedPage['access_token'])) {
                return [
                    'ok' => false,
                    'message' => 'Could not obtain a Page Access Token from the returned Pages list.',
                ];
            }

            $pageId = (string) $selectedPage['id'];
            $pageName = (string) ($selectedPage['name'] ?? 'Facebook Page');
            $permanentPageToken = (string) $selectedPage['access_token'];

            // Step 3: Ensure Page is subscribed to `leadgen` webhooks on this Meta App
            $subscribed = false;
            $subError = null;
            $subResponse = Http::withToken($permanentPageToken)
                ->timeout(15)
                ->post("https://graph.facebook.com/v20.0/{$pageId}/subscribed_apps", [
                    'subscribed_fields' => 'leadgen',
                ]);

            if ($subResponse->successful() && $subResponse->json('success')) {
                $subscribed = true;
            } else {
                $subError = $subResponse->json('error.message') ?: $subResponse->body();
            }

            // Persist all credentials
            Setting::set('facebook_app_id', $appId, 'facebook');
            Setting::set('facebook_app_secret', $appSecret, 'facebook');
            Setting::set('facebook_page_id', $pageId, 'facebook');
            Setting::set('facebook_page_name', $pageName, 'facebook');
            Setting::set('facebook_page_access_token', $permanentPageToken, 'facebook');

            $this->recordEvent('token_exchange', 'ok', "Generated Permanent (Never-Expiring) Page Token for {$pageName} ({$pageId})".($subscribed ? ' & subscribed leadgen webhook.' : " (Webhook subscribe note: {$subError})"));

            return [
                'ok' => true,
                'page_id' => $pageId,
                'page_name' => $pageName,
                'token' => $permanentPageToken,
                'subscribed' => $subscribed,
                'subscribe_error' => $subError,
                'available_pages' => array_map(fn ($p) => ['id' => $p['id'] ?? '', 'name' => $p['name'] ?? ''], $pages),
                'message' => "Permanent Never-Expiring Page Token saved for \"{$pageName}\" ({$pageId})!".($subscribed ? ' Page is subscribed to leadgen webhooks.' : ''),
            ];
        } catch (\Throwable $e) {
            Log::error('CRM Permanent Page Token exchange failed: '.$e->getMessage());

            return [
                'ok' => false,
                'message' => 'Exception while exchanging token: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Check live health of the saved Facebook Page Access Token, expiry status, webhook subscription, and lead forms.
     */
    public function diagnoseConnection(): array
    {
        $token = (string) (Setting::get('facebook_page_access_token') ?: '');
        $appId = (string) (Setting::get('facebook_app_id') ?: '');
        $appSecret = (string) (Setting::get('facebook_app_secret') ?: '');

        if ($token === '') {
            return [
                'ok' => false,
                'token_valid' => false,
                'message' => 'No Facebook Page Access Token is saved yet.',
            ];
        }

        try {
            $meResponse = Http::withToken($token)
                ->timeout(12)
                ->get('https://graph.facebook.com/v20.0/me', [
                    'fields' => 'id,name',
                ]);

            if (! $meResponse->successful()) {
                $err = $meResponse->json('error.message') ?: $meResponse->body();
                $code = $meResponse->json('error.code');
                $this->recordEvent('diagnostics', 'error', "Token check failed (Code {$code}): {$err}");

                return [
                    'ok' => false,
                    'token_valid' => false,
                    'error_code' => $code,
                    'message' => "Token INVALID or EXPIRED: {$err}",
                ];
            }

            $pageId = (string) $meResponse->json('id', '');
            $pageName = (string) $meResponse->json('name', 'Unknown');

            if ($pageId !== '') {
                Setting::set('facebook_page_id', $pageId, 'facebook');
                Setting::set('facebook_page_name', $pageName, 'facebook');
            }

            // Optional debug_token check if App ID + App Secret are present
            $expiresText = 'Valid (Add App ID & Secret to verify Never-Expiring status)';
            $isPermanent = null;
            $tokenType = null;
            $scopes = [];

            if ($appId !== '' && $appSecret !== '') {
                $debugRes = Http::timeout(10)->get('https://graph.facebook.com/v20.0/debug_token', [
                    'input_token' => $token,
                    'access_token' => "{$appId}|{$appSecret}",
                ]);

                if ($debugRes->successful() && is_array($debugRes->json('data'))) {
                    $dbg = $debugRes->json('data');
                    $expiresAt = (int) ($dbg['expires_at'] ?? 0);
                    $tokenType = (string) ($dbg['type'] ?? '');
                    $scopes = (array) ($dbg['scopes'] ?? []);

                    if ($expiresAt === 0) {
                        $isPermanent = true;
                        $expiresText = 'NEVER EXPIRES (Permanent Page Token)';
                    } else {
                        $isPermanent = false;
                        $expCarbon = Carbon::createFromTimestamp($expiresAt)->timezone(config('app.timezone', 'Asia/Kolkata'));
                        $expiresText = 'EXPIRES '.$expCarbon->format('d M Y, h:i A').' ('.$expCarbon->diffForHumans().') — Use Permanent Token Generator below!';
                    }
                }
            }

            // Check subscribed_apps on Page
            $subscribedApps = [];
            $subRes = Http::withToken($token)
                ->timeout(10)
                ->get("https://graph.facebook.com/v20.0/{$pageId}/subscribed_apps");
            if ($subRes->successful()) {
                foreach ((array) $subRes->json('data', []) as $app) {
                    $subscribedApps[] = ($app['name'] ?? 'App').' ('.($app['id'] ?? '').') ['.(implode(', ', (array) ($app['subscribed_fields'] ?? []))).']';
                }
            }

            // Check leadgen_forms on Page
            $forms = [];
            $formsError = null;
            $formsRes = Http::withToken($token)
                ->timeout(12)
                ->get("https://graph.facebook.com/v20.0/{$pageId}/leadgen_forms", [
                    'fields' => 'id,name,status,leads_count',
                    'limit' => 50,
                ]);

            if ($formsRes->successful()) {
                foreach ((array) $formsRes->json('data', []) as $f) {
                    $forms[] = [
                        'id' => (string) ($f['id'] ?? ''),
                        'name' => (string) ($f['name'] ?? 'Lead Form'),
                        'status' => (string) ($f['status'] ?? ''),
                        'leads_count' => $f['leads_count'] ?? null,
                    ];
                }
            } else {
                $formsError = $formsRes->json('error.message') ?: $formsRes->body();
            }

            return [
                'ok' => true,
                'token_valid' => true,
                'token_type' => $tokenType,
                'is_permanent' => $isPermanent,
                'expires_text' => $expiresText,
                'scopes' => $scopes,
                'page_id' => $pageId,
                'page_name' => $pageName,
                'subscribed_apps' => $subscribedApps,
                'forms' => $forms,
                'forms_error' => $formsError,
                'message' => "Connected to \"{$pageName}\" ({$pageId}) — {$expiresText}",
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'token_valid' => false,
                'message' => 'Connection check error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Pull recent leads directly from all Facebook Lead Forms on the Page (plus any configured Form ID).
     * Safely deduplicates by Meta Lead ID (`leadgen_id`) so missed leads are recovered without duplicates.
     */
    public function syncLeadsFromFacebook(int $limitPerForm = 100): array
    {
        $token = (string) (Setting::get('facebook_page_access_token') ?: Setting::get('whatsapp_access_token') ?: '');
        if ($token === '') {
            return [
                'ok' => false,
                'imported' => 0,
                'already_synced' => 0,
                'total_found' => 0,
                'forms_checked' => 0,
                'message' => 'Facebook Page Access Token is not configured in Settings.',
            ];
        }

        $formsToSync = [];
        $errors = [];

        try {
            // Discover forms from /me/leadgen_forms
            $formsRes = Http::withToken($token)
                ->timeout(15)
                ->get('https://graph.facebook.com/v20.0/me/leadgen_forms', [
                    'fields' => 'id,name,status',
                    'limit' => 50,
                ]);

            if ($formsRes->successful()) {
                foreach ((array) $formsRes->json('data', []) as $form) {
                    if (! empty($form['id'])) {
                        $formsToSync[(string) $form['id']] = (string) ($form['name'] ?? $form['id']);
                    }
                }
            } else {
                $err = $formsRes->json('error.message') ?: $formsRes->body();
                $errors[] = "Could not list Page lead forms: {$err}";
            }

            // Also include explicit Form ID if configured in Settings (e.g. 1119013791009976)
            $explicitFormId = trim((string) Setting::get('facebook_lead_form_id', ''));
            if ($explicitFormId !== '' && ! isset($formsToSync[$explicitFormId])) {
                $formsToSync[$explicitFormId] = "Form #{$explicitFormId}";
            }

            if (empty($formsToSync)) {
                $msg = ! empty($errors)
                    ? implode(' | ', $errors)
                    : 'No Lead Forms found on this Page token. Make sure this is a Page Access Token for Leena IT Solutions with leads_retrieval & pages_manage_ads permissions.';
                $this->recordEvent('sync', 'error', $msg);

                return [
                    'ok' => false,
                    'imported' => 0,
                    'already_synced' => 0,
                    'total_found' => 0,
                    'forms_checked' => 0,
                    'message' => $msg,
                ];
            }

            $imported = 0;
            $alreadySynced = 0;
            $skippedTest = 0;
            $totalFound = 0;

            foreach ($formsToSync as $formId => $formName) {
                $leadsRes = Http::withToken($token)
                    ->timeout(20)
                    ->get("https://graph.facebook.com/v20.0/{$formId}/leads", [
                        'fields' => 'created_time,id,ad_id,form_id,field_data',
                        'limit' => $limitPerForm,
                    ]);

                if (! $leadsRes->successful()) {
                    $err = $leadsRes->json('error.message') ?: $leadsRes->body();
                    $errors[] = "Form {$formName} ({$formId}): {$err}";
                    continue;
                }

                // Process oldest-first so timeline order is natural
                $leads = array_reverse((array) $leadsRes->json('data', []));

                foreach ($leads as $lead) {
                    $leadId = (string) ($lead['id'] ?? '');
                    $fieldData = (array) ($lead['field_data'] ?? []);
                    if ($leadId === '' || empty($fieldData)) {
                        continue;
                    }

                    // Skip Meta Testing Tool dummy rows during bulk ad sync
                    if ($this->isDummyTestLead($fieldData)) {
                        $skippedTest++;
                        continue;
                    }

                    $totalFound++;

                    if ($this->isMetaLeadAlreadySynced($leadId)) {
                        $alreadySynced++;
                        continue;
                    }

                    $parsed = $this->parseMetaFieldData($fieldData, array_merge($lead, [
                        'leadgen_id' => $leadId,
                        'form_name' => $formName,
                    ]));

                    if ($this->ingestLead($parsed)) {
                        $imported++;
                    }
                }
            }

            Setting::set('facebook_last_sync_at', now()->toDateTimeString(), 'facebook');

            $summary = "Checked ".count($formsToSync)." form(s): {$totalFound} real lead(s) found, {$imported} newly imported, {$alreadySynced} already in CRM.";
            if (! empty($errors)) {
                $summary .= ' Warnings: '.implode(' | ', $errors);
            }

            $this->recordEvent('sync', empty($errors) || $imported > 0 ? 'ok' : 'error', $summary);

            return [
                'ok' => empty($errors) || $imported > 0 || $totalFound > 0,
                'imported' => $imported,
                'already_synced' => $alreadySynced,
                'skipped_test' => $skippedTest,
                'total_found' => $totalFound,
                'forms_checked' => count($formsToSync),
                'errors' => $errors,
                'message' => $summary,
            ];
        } catch (\Throwable $e) {
            Log::error('CRM Facebook Lead Sync exception: '.$e->getMessage());
            $this->recordEvent('sync', 'error', 'Exception: '.$e->getMessage());

            return [
                'ok' => false,
                'imported' => 0,
                'already_synced' => 0,
                'total_found' => 0,
                'forms_checked' => count($formsToSync),
                'message' => 'Sync error: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Fetch a single lead by `leadgen_id` from Meta Graph API (used by real-time webhook).
     */
    public function fetchLeadFromGraphApi(string $leadgenId, array $metaContext = []): ?array
    {
        $token = Setting::get('facebook_page_access_token') ?: Setting::get('whatsapp_access_token');
        if (empty($token)) {
            $msg = "Webhook received leadgen_id {$leadgenId}, but Facebook Page Access Token is empty in Settings.";
            Log::warning("CRM Facebook Lead Ads: {$msg}");
            $this->recordEvent('webhook', 'error', $msg);

            return null;
        }

        try {
            $response = Http::withToken((string) $token)
                ->timeout(12)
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
                $err = $response->json('error.message') ?: $response->body();
                Log::warning('CRM Facebook Lead Ads Graph API fetch failed', [
                    'leadgen_id' => $leadgenId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                $this->recordEvent('webhook', 'error', "Failed fetching lead {$leadgenId} (HTTP {$response->status()}): {$err}");
            }
        } catch (\Throwable $e) {
            Log::error('CRM Facebook Lead Ads Graph API exception: '.$e->getMessage());
            $this->recordEvent('webhook', 'error', "Exception fetching lead {$leadgenId}: ".$e->getMessage());
        }

        return null;
    }

    /**
     * Convert Meta's `field_data` array into normalized lead attributes.
     */
    public function parseMetaFieldData(array $fieldData, array $context = []): array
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
                if (str_contains($k, 'phone') || str_contains($k, 'mobile') || str_contains($k, 'whatsapp') || str_contains($k, 'contact_number') || str_contains($k, 'number')) {
                    $candidate = Client::normalizePhone((string) $v);
                    if ($candidate && strlen($candidate) >= 10) {
                        $phone = $v;
                        break;
                    }
                }
            }
        }

        $normalizedPhone = Client::normalizePhone($phone ? (string) $phone : null);
        if ((! $normalizedPhone || strlen($normalizedPhone) < 10) && ($leadgenId !== '' || ! empty($flat))) {
            $idDigits = preg_replace('/\D/', '', $leadgenId);
            $normalizedPhone = '99'.str_pad(substr($idDigits ?: (string) time(), -8), 8, '0', STR_PAD_LEFT);
            $extraAnswers[] = 'Note: Meta Lead placeholder phone generated (raw phone: '.($phone ?: 'none').')';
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

        $company = $flat['company_name'] ?? $flat['company'] ?? $flat['turf_name'] ?? null;
        foreach ($flat as $k => $v) {
            if (! $company && (str_contains($k, 'turf_name') || str_contains($k, 'venue_name') || str_contains($k, 'what_is_your_turf'))) {
                $company = $v;
            }
        }
        if ($company && str_contains(strtolower($company), 'test lead: dummy data')) {
            $company = 'Meta Test Turf Arena';
        }

        if (! empty($context['form_name'])) {
            $extraAnswers[] = 'Form: '.$context['form_name'];
        }
        if (! empty($context['ad_name'])) {
            $extraAnswers[] = 'Ad: '.$context['ad_name'];
        }
        if (! empty($context['campaign_name'])) {
            $extraAnswers[] = 'Campaign: '.$context['campaign_name'];
        }
        if (! empty($context['created_time']) && ! is_numeric($context['created_time'])) {
            try {
                $submittedAt = Carbon::parse((string) $context['created_time'])->timezone(config('app.timezone', 'Asia/Kolkata'));
                $extraAnswers[] = 'Submitted At: '.$submittedAt->format('d M Y, h:i A');
            } catch (\Throwable) {
            }
        }
        if ($leadgenId !== '') {
            $extraAnswers[] = 'Meta Lead ID: '.$leadgenId;
        }

        return [
            'meta_lead_id' => $leadgenId !== '' ? $leadgenId : null,
            'created_time' => $context['created_time'] ?? null,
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
     * and schedule a Follow-Up task. Idempotent per `meta_lead_id`.
     */
    public function ingestLead(array $data): ?Client
    {
        $metaLeadId = ! empty($data['meta_lead_id']) ? trim((string) $data['meta_lead_id']) : null;
        if ($metaLeadId && $this->isMetaLeadAlreadySynced($metaLeadId)) {
            return Client::withTrashed()->where('notes', 'like', "%Meta Lead ID: {$metaLeadId}%")->first();
        }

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

        $communicatedAt = now();
        if (! empty($data['created_time']) && ! is_numeric($data['created_time'])) {
            try {
                $communicatedAt = Carbon::parse((string) $data['created_time'])->timezone(config('app.timezone', 'Asia/Kolkata'));
            } catch (\Throwable) {
                $communicatedAt = now();
            }
        }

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

        $isBrandNewLead = false;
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
                $client->notes = trim(($client->notes ? $client->notes."\n\n" : '')."[{$sourceName} ".$communicatedAt->format('d M Y H:i')."]\n".$notes);
            }
            $client->save();
        } else {
            $isBrandNewLead = true;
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
                'notes' => $notes !== '' ? "[{$sourceName} ".$communicatedAt->format('d M Y H:i')."]\n".$notes : null,
            ]);
        }

        $client->categories()->syncWithoutDetaching([
            $category->id => ['is_primary' => $client->categories()->count() === 0],
        ]);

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
            'communicated_at' => $communicatedAt,
        ]);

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

        $this->scoring->recalculate($client);

        if ($isBrandNewLead) {
            $recipients = User::where('is_active', true)
                ->where(function ($q) use ($client) {
                    $q->whereIn('role', ['admin', 'manager']);
                    if ($client->assigned_to) {
                        $q->orWhere('id', $client->assigned_to);
                    }
                })
                ->get();

            foreach ($recipients as $recipient) {
                $recipient->notify(CrmAlertNotification::newLead($client, $sourceName));
            }

            // Automatically trigger Multi-Language WhatsApp Turf Onboarding Bot for new Turf Booking leads
            $isFromTurfPlatform = str_contains(strtolower($sourceName), 'turfbooking platform');
            $autoOnboardEnabled = (string) Setting::get('whatsapp_auto_onboard_turf_leads', '1') === '1';

            if (! $isFromTurfPlatform && strcasecmp($categoryName, 'Turf Booking') === 0 && $autoOnboardEnabled) {
                try {
                    app(TurfOnboardingBridgeService::class)->triggerInvite($client, null, true);
                } catch (\Throwable $e) {
                    Log::warning('Auto WhatsApp Turf Onboarding invite skipped: '.$e->getMessage());
                }
            }
        }

        return $client;
    }

    public function isMetaLeadAlreadySynced(string $leadgenId): bool
    {
        if ($leadgenId === '') {
            return false;
        }

        return Client::withTrashed()
            ->where('notes', 'like', "%Meta Lead ID: {$leadgenId}%")
            ->exists();
    }

    protected function isDummyTestLead(array $fieldData): bool
    {
        foreach ($fieldData as $field) {
            $val = strtolower((string) ($field['values'][0] ?? ''));
            if (str_contains($val, 'test lead: dummy data')) {
                return true;
            }
        }

        return false;
    }

    protected function pickTargetPage(array $pages, ?string $preferred): ?array
    {
        $preferred = trim((string) ($preferred ?: Setting::get('facebook_page_id', '') ?: 'Leena IT Solutions'));

        if ($preferred !== '') {
            foreach ($pages as $page) {
                if ((string) ($page['id'] ?? '') === $preferred || strcasecmp((string) ($page['name'] ?? ''), $preferred) === 0) {
                    return $page;
                }
            }
            foreach ($pages as $page) {
                if (stripos((string) ($page['name'] ?? ''), $preferred) !== false) {
                    return $page;
                }
            }
        }

        return $pages[0] ?? null;
    }

    public function recordEvent(string $type, string $status, string $message): void
    {
        $existing = $this->getRecentLogs();
        array_unshift($existing, [
            'time' => now()->format('d M, h:i:s A'),
            'type' => $type,
            'status' => $status,
            'message' => mb_strimwidth($message, 0, 350, '…'),
        ]);

        Setting::set('facebook_recent_logs', json_encode(array_slice($existing, 0, 12)), 'facebook');
    }

    public function getRecentLogs(): array
    {
        $raw = Setting::get('facebook_recent_logs');
        if (! $raw) {
            return [];
        }

        $decoded = json_decode((string) $raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
