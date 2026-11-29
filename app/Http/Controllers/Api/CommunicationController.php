<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Communication;
use App\Models\FollowUp;
use App\Services\ClientScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CommunicationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Communication::query()
            ->visibleTo($request->user())
            ->with(['client:id,name,company,mobile', 'user:id,name'])
            ->orderByDesc('communicated_at')
            ->orderByDesc('id');

        if ($channel = $request->input('channel')) {
            $query->where('channel', $channel);
        }

        if ($direction = $request->input('direction')) {
            $query->where('direction', $direction);
        }

        if ($request->filled('min_rating')) {
            $query->where('response_rating', '>=', (int) $request->input('min_rating'));
        }

        if ($request->filled('max_rating')) {
            $query->where('response_rating', '<=', (int) $request->input('max_rating'));
        }

        return response()->json([
            'status' => true,
            'communications' => $query->paginate($request->integer('per_page', 25)),
        ]);
    }

    public function clientHistory(Request $request, Client $client): JsonResponse
    {
        $this->authorizeClient($request, $client);

        $communications = $client->communications()
            ->with('user:id,name')
            ->paginate($request->integer('per_page', 25));

        return response()->json([
            'status' => true,
            'communications' => $communications,
        ]);
    }

    public function store(Request $request, Client $client, ClientScoringService $scoring): JsonResponse
    {
        $this->authorizeClient($request, $client);

        $validated = $request->validate([
            'channel' => ['required', 'string', 'in:call,sms,whatsapp,email,meeting,visit'],
            'direction' => ['nullable', 'string', 'in:outbound,inbound'],
            'summary' => ['required', 'string', 'max:5000'],
            'outcome' => ['nullable', 'string', 'max:50'],
            'response_rating' => ['nullable', 'integer', 'min:0', 'max:9'],
            'duration_seconds' => ['nullable', 'integer', 'min:0', 'max:86400'],
            'communicated_at' => ['nullable', 'date'],
            // Optional chained follow-up creation
            'next_follow_up_at' => ['nullable', 'date'],
            'follow_up_channel' => ['nullable', 'string', 'in:call,sms,whatsapp,email,meeting,visit'],
            'follow_up_purpose' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();

        $comm = $client->communications()->create([
            'user_id' => $user->id,
            'channel' => $validated['channel'],
            'direction' => $validated['direction'] ?? 'outbound',
            'summary' => $validated['summary'],
            'outcome' => $validated['outcome'] ?? null,
            'response_rating' => $validated['response_rating'] ?? null,
            'duration_seconds' => $validated['duration_seconds'] ?? null,
            'communicated_at' => $validated['communicated_at'] ?? now(),
        ]);

        $followUp = null;
        if (! empty($validated['next_follow_up_at'])) {
            $followUp = FollowUp::create([
                'client_id' => $client->id,
                'user_id' => $client->assigned_to ?: $user->id,
                'created_by' => $user->id,
                'communication_id' => $comm->id,
                'due_at' => $validated['next_follow_up_at'],
                'channel' => $validated['follow_up_channel'] ?? $validated['channel'],
                'purpose' => $validated['follow_up_purpose'] ?? 'Scheduled follow-up after ' . $validated['channel'],
                'status' => 'pending',
            ]);
        }

        $updatedClient = $scoring->recalculate($client);

        return response()->json([
            'status' => true,
            'message' => 'Communication logged successfully.',
            'communication' => $comm->load('user:id,name'),
            'follow_up' => $followUp,
            'client_scores' => [
                'interest_rating' => $updatedClient->interest_rating,
                'conversion_score' => $updatedClient->conversion_score,
                'conversion_band' => $updatedClient->conversion_band,
                'suggested_status_id' => $updatedClient->suggested_status_id,
                'suggested_reason' => $updatedClient->suggested_reason,
            ],
        ], 201);
    }

    protected function authorizeClient(Request $request, Client $client): void
    {
        $user = $request->user();
        if (! $user->canViewAllClients() && (int) $client->assigned_to !== (int) $user->id) {
            abort(403, 'You are not authorized to access this client.');
        }
    }
}
