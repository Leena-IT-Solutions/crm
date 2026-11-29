<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\RunCampaignJob;
use App\Models\Campaign;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function index(): JsonResponse
    {
        $campaigns = Campaign::with(['template:id,name,channel', 'creator:id,name'])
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
            'template_id' => ['nullable', 'exists:message_templates,id'],
            'audience_filters' => ['nullable', 'array'],
            'frequency' => ['required', 'in:once,daily,weekly,every_n_days,monthly'],
            'interval_days' => ['nullable', 'integer', 'min:1', 'max:365'],
            'send_time' => ['nullable', 'string', 'max:10'],
            'start_at' => ['required', 'date'],
            'end_at' => ['nullable', 'date', 'after_or_equal:start_at'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $campaign = new Campaign([
            'name' => $validated['name'],
            'channel' => $validated['channel'],
            'template_id' => $validated['channel'] === 'call' ? null : ($validated['template_id'] ?? null),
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

    public function runNow(Campaign $campaign): JsonResponse
    {
        RunCampaignJob::dispatchSync($campaign->id);

        return response()->json([
            'status' => true,
            'message' => 'Campaign executed immediately.',
            'campaign' => $campaign->fresh(),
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
