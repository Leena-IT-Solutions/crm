<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\FollowUp;
use App\Models\User;
use App\Notifications\CrmAlertNotification;
use App\Services\ClientScoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowUpController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $scope = $request->input('scope', 'pending'); // today, overdue, upcoming, completed, all
        $query = FollowUp::query()
            ->visibleTo($request->user())
            ->with(['client:id,name,company,mobile,whatsapp_number,interest_rating,conversion_score', 'assignee:id,name']);

        match ($scope) {
            'today' => $query->where('status', 'pending')->whereDate('due_at', today())->orderBy('due_at'),
            'overdue' => $query->where('status', 'pending')->where('due_at', '<', now())->orderBy('due_at'),
            'upcoming' => $query->where('status', 'pending')->where('due_at', '>', now()->endOfDay())->orderBy('due_at'),
            'completed' => $query->where('status', 'done')->orderByDesc('completed_at'),
            'all' => $query->orderByDesc('due_at'),
            default => $query->where('status', 'pending')->orderBy('due_at'),
        };

        if ($channel = $request->input('channel')) {
            $query->where('channel', $channel);
        }

        return response()->json([
            'status' => true,
            'follow_ups' => $query->paginate($request->integer('per_page', 25)),
        ]);
    }

    public function today(Request $request): JsonResponse
    {
        $user = $request->user();

        $todayItems = FollowUp::visibleTo($user)
            ->with(['client:id,name,company,mobile,whatsapp_number,interest_rating,conversion_score', 'assignee:id,name'])
            ->where('status', 'pending')
            ->whereDate('due_at', today())
            ->orderBy('due_at')
            ->get();

        $overdueItems = FollowUp::visibleTo($user)
            ->with(['client:id,name,company,mobile,whatsapp_number,interest_rating,conversion_score', 'assignee:id,name'])
            ->where('status', 'pending')
            ->where('due_at', '<', today())
            ->orderBy('due_at')
            ->get();

        return response()->json([
            'status' => true,
            'today_count' => $todayItems->count(),
            'overdue_count' => $overdueItems->count(),
            'today' => $todayItems,
            'overdue' => $overdueItems,
        ]);
    }

    public function clientFollowUps(Request $request, Client $client): JsonResponse
    {
        $this->authorizeClient($request, $client);

        return response()->json([
            'status' => true,
            'follow_ups' => $client->followUps()->with('assignee:id,name')->orderByDesc('due_at')->get(),
        ]);
    }

    public function store(Request $request, Client $client): JsonResponse
    {
        $this->authorizeClient($request, $client);

        $validated = $request->validate([
            'due_at' => ['required', 'date'],
            'channel' => ['required', 'string', 'in:call,sms,whatsapp,email,meeting,visit'],
            'purpose' => ['required', 'string', 'max:255'],
            'user_id' => ['nullable', 'exists:users,id'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $user = $request->user();

        $followUp = FollowUp::create([
            'client_id' => $client->id,
            'user_id' => ($user->canViewAllClients() && ! empty($validated['user_id'])) ? $validated['user_id'] : ($client->assigned_to ?: $user->id),
            'created_by' => $user->id,
            'due_at' => $validated['due_at'],
            'channel' => $validated['channel'],
            'purpose' => $validated['purpose'],
            'status' => 'pending',
            'remarks' => $validated['remarks'] ?? null,
        ]);

        if ($followUp->user_id && (int) $followUp->user_id !== (int) $user->id) {
            $targetAssignee = User::where('id', $followUp->user_id)->where('is_active', true)->first();
            $targetAssignee?->notify(CrmAlertNotification::followUpAssigned(
                $client,
                $followUp->id,
                $followUp->channel,
                $followUp->purpose,
                $followUp->due_at->timezone(config('app.timezone', 'Asia/Kolkata'))->format('d M, h:i A'),
                $user->name
            ));
        }

        return response()->json([
            'status' => true,
            'message' => 'Follow-up scheduled successfully.',
            'follow_up' => $followUp->load('assignee:id,name'),
        ], 201);
    }

    public function complete(Request $request, FollowUp $followUp, ClientScoringService $scoring): JsonResponse
    {
        $client = $followUp->client;
        $this->authorizeClient($request, $client);

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:2000'],
            'log_communication' => ['nullable', 'boolean'],
            'outcome' => ['nullable', 'string', 'max:50'],
            'response_rating' => ['nullable', 'integer', 'min:0', 'max:9'],
            'duration_seconds' => ['nullable', 'integer', 'min:0'],
            'next_follow_up_at' => ['nullable', 'date'],
            'next_purpose' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();

        $followUp->update([
            'status' => 'done',
            'completed_at' => now(),
            'remarks' => $validated['remarks'] ?? $followUp->remarks,
        ]);

        $comm = null;
        if ($request->boolean('log_communication', true)) {
            $comm = $client->communications()->create([
                'user_id' => $user->id,
                'channel' => $followUp->channel,
                'direction' => 'outbound',
                'summary' => $validated['remarks'] ?: ('Completed follow-up: ' . $followUp->purpose),
                'outcome' => $validated['outcome'] ?? 'connected',
                'response_rating' => $validated['response_rating'] ?? null,
                'duration_seconds' => $validated['duration_seconds'] ?? null,
                'communicated_at' => now(),
            ]);
        }

        $nextFollowUp = null;
        if (! empty($validated['next_follow_up_at'])) {
            $nextFollowUp = FollowUp::create([
                'client_id' => $client->id,
                'user_id' => $followUp->user_id ?: $user->id,
                'created_by' => $user->id,
                'communication_id' => $comm?->id,
                'due_at' => $validated['next_follow_up_at'],
                'channel' => $followUp->channel,
                'purpose' => $validated['next_purpose'] ?? 'Follow-up continuation',
                'status' => 'pending',
            ]);
        }

        $scoring->recalculate($client);

        return response()->json([
            'status' => true,
            'message' => 'Follow-up marked done.',
            'follow_up' => $followUp->fresh(),
            'communication' => $comm,
            'next_follow_up' => $nextFollowUp,
        ]);
    }

    public function reschedule(Request $request, FollowUp $followUp): JsonResponse
    {
        $this->authorizeClient($request, $followUp->client);

        $validated = $request->validate([
            'due_at' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
        ]);

        $followUp->update([
            'status' => 'rescheduled',
            'remarks' => $validated['remarks'] ?? $followUp->remarks,
        ]);

        $newFollowUp = FollowUp::create([
            'client_id' => $followUp->client_id,
            'user_id' => $followUp->user_id,
            'created_by' => $request->user()->id,
            'due_at' => $validated['due_at'],
            'channel' => $followUp->channel,
            'purpose' => $followUp->purpose,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Follow-up rescheduled.',
            'follow_up' => $newFollowUp,
        ]);
    }

    protected function authorizeClient(Request $request, Client $client): void
    {
        $user = $request->user();
        if (! $user->canViewAllClients() && (int) $client->assigned_to !== (int) $user->id) {
            abort(403, 'You are not authorized to access this client.');
        }
    }
}
