<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientStatus;
use App\Models\Communication;
use App\Models\FollowUp;
use App\Services\ClientScoringService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $baseClients = fn () => Client::query()->visibleTo($user);

        $totalClients = $baseClients()->count();
        $convertedClients = $baseClients()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'converted'))->count();
        $interestedClients = $baseClients()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'interested'))->count();
        $notInterestedClients = $baseClients()->whereHas('status', fn (Builder $q) => $q->whereIn('segment_type', ['not_interested', 'lost']))->count();
        $hotLeads = $baseClients()->where('conversion_score', '>=', 7)->count();
        $warmLeads = $baseClients()->whereBetween('conversion_score', [4, 6])->count();
        $coldLeads = $baseClients()->where('conversion_score', '<=', 3)->count();
        $pipelineValue = (float) $baseClients()->sum('deal_value');
        $conversionRate = $totalClients > 0 ? round(($convertedClients / $totalClients) * 100, 1) : 0.0;

        $todayFollowUpsCount = FollowUp::visibleTo($user)->where('status', 'pending')->whereDate('due_at', today())->count();
        $overdueFollowUpsCount = FollowUp::visibleTo($user)->where('status', 'pending')->where('due_at', '<', now())->count();

        $funnel = ClientStatus::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (ClientStatus $status) use ($user, $totalClients) {
                $count = Client::visibleTo($user)->where('status_id', $status->id)->count();

                return [
                    'id' => $status->id,
                    'name' => $status->name,
                    'color' => $status->color,
                    'segment_type' => $status->segment_type,
                    'count' => $count,
                    'percentage' => $totalClients > 0 ? round(($count / $totalClients) * 100, 1) : 0,
                ];
            });

        $categoryBreakdown = ClientCategory::where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(function (ClientCategory $cat) use ($user) {
                $count = Client::visibleTo($user)
                    ->whereHas('categories', fn (Builder $q) => $q->where('client_categories.id', $cat->id))
                    ->count();

                return [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'color' => $cat->color,
                    'count' => $count,
                ];
            });

        $dueFollowUps = FollowUp::visibleTo($user)
            ->with(['client:id,name,company,mobile,interest_rating,conversion_score', 'assignee:id,name'])
            ->where('status', 'pending')
            ->where('due_at', '<=', now()->endOfDay())
            ->orderBy('due_at')
            ->limit(10)
            ->get();

        $recentCommunications = Communication::visibleTo($user)
            ->with(['client:id,name,mobile', 'user:id,name'])
            ->orderByDesc('communicated_at')
            ->limit(10)
            ->get();

        return response()->json([
            'status' => true,
            'kpis' => [
                'total_clients' => $totalClients,
                'converted_clients' => $convertedClients,
                'interested_clients' => $interestedClients,
                'non_converted_clients' => $notInterestedClients,
                'conversion_rate' => $conversionRate,
                'hot_leads' => $hotLeads,
                'warm_leads' => $warmLeads,
                'cold_leads' => $coldLeads,
                'pipeline_value' => $pipelineValue,
                'today_follow_ups' => $todayFollowUpsCount,
                'overdue_follow_ups' => $overdueFollowUpsCount,
            ],
            'funnel' => $funnel,
            'categories' => $categoryBreakdown,
            'due_follow_ups' => $dueFollowUps,
            'recent_communications' => $recentCommunications,
        ]);
    }

    public function acceptSuggestion(Request $request, Client $client, ClientScoringService $scoring): JsonResponse
    {
        $user = $request->user();
        if (! $user->canViewAllClients() && (int) $client->assigned_to !== (int) $user->id) {
            abort(403);
        }

        if (! $client->suggested_status_id) {
            return response()->json(['status' => false, 'message' => 'No active suggestion for this client.'], 422);
        }

        $oldStatusId = $client->status_id;
        $target = ClientStatus::findOrFail($client->suggested_status_id);
        $reason = $client->suggested_reason;

        $client->update([
            'status_id' => $target->id,
            'converted_at' => $target->segment_type === 'converted' ? ($client->converted_at ?? now()) : $client->converted_at,
            'suggested_status_id' => null,
            'suggested_reason' => null,
        ]);

        $client->statusHistories()->create([
            'from_status_id' => $oldStatusId,
            'to_status_id' => $target->id,
            'changed_by' => $user->id,
            'remark' => 'Confirmed suggestion: ' . $reason,
        ]);

        $scoring->recalculate($client);

        return response()->json([
            'status' => true,
            'message' => "Client moved to '{$target->name}'.",
            'client' => $client->fresh(['status', 'categories']),
        ]);
    }
}
