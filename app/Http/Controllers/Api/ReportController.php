<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\Communication;
use App\Models\FollowUp;
use App\Models\MessageLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();

        $byCategory = ClientCategory::orderBy('name')->get()->map(function (ClientCategory $cat) use ($user) {
            $base = fn () => Client::visibleTo($user)->whereHas('categories', fn (Builder $q) => $q->where('client_categories.id', $cat->id));
            $total = $base()->count();
            $converted = $base()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'converted'))->count();
            $interested = $base()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'interested'))->count();

            return [
                'id' => $cat->id,
                'name' => $cat->name,
                'color' => $cat->color,
                'total' => $total,
                'converted' => $converted,
                'interested' => $interested,
                'conversion_rate' => $total > 0 ? round(($converted / $total) * 100, 1) : 0,
            ];
        });

        $bySource = ClientSource::orderBy('name')->get()->map(function (ClientSource $src) use ($user) {
            $base = fn () => Client::visibleTo($user)->where('source_id', $src->id);
            $total = $base()->count();
            $converted = $base()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'converted'))->count();

            return [
                'id' => $src->id,
                'name' => $src->name,
                'color' => $src->color,
                'total' => $total,
                'converted' => $converted,
                'conversion_rate' => $total > 0 ? round(($converted / $total) * 100, 1) : 0,
            ];
        });

        $ratingDistribution = [];
        for ($r = 0; $r <= 9; $r++) {
            $ratingDistribution[] = [
                'rating' => $r,
                'label' => Communication::ratingLabel($r),
                'communications_count' => Communication::visibleTo($user)->where('response_rating', $r)->count(),
                'clients_count' => Client::visibleTo($user)->where('interest_rating', $r)->count(),
            ];
        }

        $messageStats = [
            'sms' => [
                'sent' => MessageLog::visibleTo($user)->where('channel', 'sms')->whereIn('status', ['sent', 'delivered', 'read'])->count(),
                'failed' => MessageLog::visibleTo($user)->where('channel', 'sms')->where('status', 'failed')->count(),
            ],
            'whatsapp' => [
                'sent' => MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'sent')->count(),
                'delivered' => MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'delivered')->count(),
                'read' => MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'read')->count(),
                'failed' => MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'failed')->count(),
            ],
        ];

        $staffPerformance = $user->canViewAllClients()
            ? User::orderBy('name')->get()->map(function (User $u) {
                $total = Client::where('assigned_to', $u->id)->count();
                $converted = Client::where('assigned_to', $u->id)->whereHas('status', fn ($q) => $q->where('segment_type', 'converted'))->count();

                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'role' => $u->role,
                    'assigned_clients' => $total,
                    'converted_clients' => $converted,
                    'conversion_rate' => $total > 0 ? round(($converted / $total) * 100, 1) : 0,
                    'communications_logged' => Communication::where('user_id', $u->id)->count(),
                    'follow_ups_completed' => FollowUp::where('user_id', $u->id)->where('status', 'done')->count(),
                ];
            })
            : [];

        return response()->json([
            'status' => true,
            'by_category' => $byCategory,
            'by_source' => $bySource,
            'rating_distribution' => $ratingDistribution,
            'message_stats' => $messageStats,
            'staff_performance' => $staffPerformance,
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'unread_count' => $request->user()->unreadNotifications()->count(),
            'notifications' => $request->user()->notifications()->limit(30)->get(),
        ]);
    }

    public function markNotificationsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'status' => true,
            'message' => 'All notifications marked as read.',
        ]);
    }
}
