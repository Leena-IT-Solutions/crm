<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\RunCampaignJob;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\MessageLog;
use App\Services\MessagingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function index(): JsonResponse
    {
        $campaigns = Campaign::with(['template:id,name,channel,body', 'creator:id,name'])
            ->withCount('messageLogs')
            ->orderByDesc('id')
            ->get()
            ->map(function (Campaign $c) {
                $c->setAttribute('audience_count', Campaign::buildAudienceQuery($c->audience_filters ?? [])->count());

                return $c;
            });

        return response()->json([
            'status' => true,
            'campaigns' => $campaigns,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', 'in:sms,whatsapp,call'],
            'delivery_mode' => ['nullable', 'in:api,user_phone'],
            'sender_scope' => ['nullable', 'in:all,assigned_only'],
            'template_id' => ['nullable', 'exists:message_templates,id'],
            'audience_filters' => ['nullable', 'array'],
            'frequency' => ['required', 'in:once,daily,weekly,every_n_days,monthly'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'send_time' => ['nullable', 'string', 'max:10'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $channel = $validated['channel'];
        $deliveryMode = $channel === 'call' ? 'api' : ($validated['delivery_mode'] ?? 'api');

        $campaign = new Campaign([
            'name' => $validated['name'],
            'channel' => $channel,
            'delivery_mode' => $deliveryMode,
            'sender_scope' => $deliveryMode === 'user_phone' ? ($validated['sender_scope'] ?? 'all') : 'all',
            'template_id' => $channel === 'call' ? null : ($validated['template_id'] ?? null),
            'audience_filters' => $validated['audience_filters'] ?? [],
            'frequency' => $validated['frequency'],
            'interval_days' => $validated['interval_days'] ?? null,
            'send_time' => $validated['send_time'] ?? '10:00',
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'created_by' => $request->user()->id,
        ]);
        $campaign->next_run_at = $campaign->calculateNextRunAt();
        $campaign->save();

        return response()->json([
            'status' => true,
            'message' => 'Campaign scheduled successfully.',
            'campaign' => $campaign->load('template'),
        ], 201);
    }

    public function update(Request $request, Campaign $campaign): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'channel' => ['required', 'in:sms,whatsapp,call'],
            'delivery_mode' => ['nullable', 'in:api,user_phone'],
            'sender_scope' => ['nullable', 'in:all,assigned_only'],
            'template_id' => ['nullable', 'exists:message_templates,id'],
            'audience_filters' => ['nullable', 'array'],
            'frequency' => ['required', 'in:once,daily,weekly,every_n_days,monthly'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'send_time' => ['nullable', 'string', 'max:10'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $channel = $validated['channel'];
        $deliveryMode = $channel === 'call' ? 'api' : ($validated['delivery_mode'] ?? $campaign->delivery_mode ?? 'api');

        $campaign->fill([
            'name' => $validated['name'],
            'channel' => $channel,
            'delivery_mode' => $deliveryMode,
            'sender_scope' => $deliveryMode === 'user_phone' ? ($validated['sender_scope'] ?? 'all') : 'all',
            'template_id' => $channel === 'call' ? null : ($validated['template_id'] ?? null),
            'audience_filters' => $validated['audience_filters'] ?? [],
            'frequency' => $validated['frequency'],
            'interval_days' => $validated['interval_days'] ?? null,
            'send_time' => $validated['send_time'] ?? '10:00',
            'start_at' => $validated['start_at'],
            'end_at' => $validated['end_at'] ?? null,
            'is_active' => $validated['is_active'] ?? $campaign->is_active,
        ]);
        $campaign->next_run_at = $campaign->calculateNextRunAt();
        $campaign->save();

        return response()->json([
            'status' => true,
            'message' => 'Campaign updated successfully.',
            'campaign' => $campaign->load('template'),
        ]);
    }

    public function runNow(Request $request, Campaign $campaign): JsonResponse
    {
        $forceApi = $request->boolean('force_api', true);
        RunCampaignJob::dispatchSync($campaign->id, $forceApi);

        return response()->json([
            'status' => true,
            'message' => $forceApi
                ? 'Campaign executed immediately via API gateway.'
                : 'Campaign queued for phone dispatch.',
            'campaign' => $campaign->fresh(),
        ]);
    }

    /**
     * Build personalized phone dispatch queue (SMS SIM or Personal/Business WhatsApp)
     * for the logged-in user.
     */
    public function phoneQueue(Request $request, Campaign $campaign, MessagingService $messaging): JsonResponse
    {
        if ($campaign->channel === 'call') {
            return response()->json([
                'status' => false,
                'message' => 'Call campaigns generate Follow-up call tasks rather than message queues.',
            ], 422);
        }

        $campaign->loadMissing('template');
        $templateBody = (string) ($campaign->template?->body ?? 'Hello {name},');
        $user = $request->user();

        $clients = $campaign->buildPhoneAudienceForUser($user)
            ->with('assignee:id,name')
            ->orderBy('name')
            ->limit(500)
            ->get();

        $sentTodayClientIds = MessageLog::where('campaign_id', $campaign->id)
            ->where('status', 'sent')
            ->whereDate('sent_at', today())
            ->pluck('client_id')
            ->flip();

        $queue = [];
        $sentTodayCount = 0;

        foreach ($clients as $client) {
            $to = $campaign->channel === 'whatsapp' ? $client->whatsapp_phone : $client->mobile;
            if (empty(trim((string) $to))) {
                continue;
            }

            $alreadySent = $sentTodayClientIds->has($client->id);
            if ($alreadySent) {
                $sentTodayCount++;
            }

            $queue[] = [
                'client_id' => $client->id,
                'name' => $client->name,
                'company' => $client->company,
                'city' => $client->city,
                'mobile' => $client->mobile,
                'whatsapp_phone' => $client->whatsapp_phone,
                'to' => (string) $to,
                'message' => $messaging->renderTemplate($templateBody, $client, $user),
                'already_sent_today' => $alreadySent,
            ];
        }

        return response()->json([
            'status' => true,
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'channel' => $campaign->channel,
                'delivery_mode' => $campaign->delivery_mode ?: 'api',
                'sender_scope' => $campaign->sender_scope ?: 'all',
                'template_id' => $campaign->template_id,
                'template_name' => $campaign->template?->name,
            ],
            'summary' => [
                'total' => count($queue),
                'sent_today' => $sentTodayCount,
                'pending' => max(0, count($queue) - $sentTodayCount),
            ],
            'queue' => $queue,
        ]);
    }

    /**
     * Record a message dispatched from the user's own Phone SIM or WhatsApp app,
     * keeping MessageLogs and Client 360° Communication Timeline 100% in sync.
     */
    public function logPhoneDispatch(Request $request, Campaign $campaign): JsonResponse
    {
        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'status' => ['required', 'in:sent,failed'],
            'to' => ['required', 'string', 'max:40'],
            'body' => ['required', 'string'],
            'provider' => ['nullable', 'string', 'max:40'],
            'error_message' => ['nullable', 'string', 'max:500'],
            'complete_batch' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $client = Client::findOrFail($validated['client_id']);
        $isSent = $validated['status'] === 'sent';
        $provider = $validated['provider'] ?: ($campaign->channel === 'whatsapp' ? 'user_phone_whatsapp' : 'user_phone_sim');

        $log = MessageLog::create([
            'campaign_id' => $campaign->id,
            'client_id' => $client->id,
            'template_id' => $campaign->template_id,
            'sent_by' => $user->id,
            'channel' => $campaign->channel,
            'to' => $validated['to'],
            'body' => $validated['body'],
            'status' => $validated['status'],
            'provider' => $provider,
            'error_message' => $validated['error_message'] ?? null,
            'sent_at' => $isSent ? now() : null,
        ]);

        if ($isSent) {
            $viaLabel = $campaign->channel === 'whatsapp' ? 'User WhatsApp' : 'User SIM SMS';
            $client->communications()->create([
                'user_id' => $user->id,
                'channel' => $campaign->channel,
                'direction' => 'outbound',
                'summary' => "[{$viaLabel}] " . $validated['body'],
                'outcome' => 'message_sent',
                'communicated_at' => now(),
            ]);
            $client->updateQuietly(['last_contacted_at' => now()]);
        }

        if ($request->boolean('complete_batch')) {
            $campaign->last_run_at = now();
            $campaign->pending_phone_batch_at = null;
            $campaign->runs_count = $campaign->runs_count + 1;
            if ($campaign->frequency === 'once') {
                $campaign->is_active = false;
                $campaign->next_run_at = null;
            } elseif (! $campaign->next_run_at || $campaign->next_run_at->isPast()) {
                $campaign->next_run_at = $campaign->calculateNextRunAt(now());
            }
            $campaign->save();
        }

        return response()->json([
            'status' => true,
            'log_id' => $log->id,
        ]);
    }

    public function destroy(Campaign $campaign): JsonResponse
    {
        $campaign->delete();

        return response()->json([
            'status' => true,
            'message' => 'Campaign deleted.',
        ]);
    }
}
