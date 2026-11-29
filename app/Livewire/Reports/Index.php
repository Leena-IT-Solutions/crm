<?php

namespace App\Livewire\Reports;

use App\Models\Client;
use App\Models\ClientCategory;
use App\Models\ClientSource;
use App\Models\Communication;
use App\Models\FollowUp;
use App\Models\MessageLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Index extends Component
{
    public string $period = 'all'; // all, 30d, 90d, month

    protected function applyPeriod(Builder $query, string $column = 'created_at'): Builder
    {
        return match ($this->period) {
            'month' => $query->whereMonth($column, now()->month)->whereYear($column, now()->year),
            '30d' => $query->where($column, '>=', now()->subDays(30)),
            '90d' => $query->where($column, '>=', now()->subDays(90)),
            default => $query,
        };
    }

    public function render()
    {
        $user = Auth::user();

        $categoryRows = ClientCategory::orderBy('name')->get()->map(function (ClientCategory $cat) use ($user) {
            $base = fn () => $this->applyPeriod(
                Client::visibleTo($user)->whereHas('categories', fn (Builder $q) => $q->where('client_categories.id', $cat->id))
            );
            $total = $base()->count();
            $converted = $base()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'converted'))->count();
            $interested = $base()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'interested'))->count();
            $nonConverted = $base()->whereHas('status', fn (Builder $q) => $q->whereIn('segment_type', ['not_interested', 'lost']))->count();
            $dealSum = (float) $base()->sum('deal_value');

            return [
                'name' => $cat->name,
                'color' => $cat->color,
                'total' => $total,
                'converted' => $converted,
                'interested' => $interested,
                'non_converted' => $nonConverted,
                'rate' => $total > 0 ? round(($converted / $total) * 100, 1) : 0,
                'deal_value' => $dealSum,
            ];
        });

        $sourceRows = ClientSource::orderBy('name')->get()->map(function (ClientSource $src) use ($user) {
            $base = fn () => $this->applyPeriod(Client::visibleTo($user)->where('source_id', $src->id));
            $total = $base()->count();
            $converted = $base()->whereHas('status', fn (Builder $q) => $q->where('segment_type', 'converted'))->count();

            return [
                'name' => $src->name,
                'color' => $src->color,
                'total' => $total,
                'converted' => $converted,
                'rate' => $total > 0 ? round(($converted / $total) * 100, 1) : 0,
            ];
        });

        $totalRatedComms = max(1, $this->applyPeriod(Communication::visibleTo($user)->whereNotNull('response_rating'), 'communicated_at')->count());
        $ratingHistogram = [];
        for ($r = 0; $r <= 9; $r++) {
            $cnt = $this->applyPeriod(Communication::visibleTo($user)->where('response_rating', $r), 'communicated_at')->count();
            $ratingHistogram[] = [
                'rating' => $r,
                'label' => Communication::ratingLabel($r),
                'count' => $cnt,
                'pct' => round(($cnt / $totalRatedComms) * 100, 1),
            ];
        }

        $staffRows = $user->canViewAllClients()
            ? User::orderBy('name')->get()->map(function (User $u) {
                $total = $this->applyPeriod(Client::where('assigned_to', $u->id))->count();
                $converted = $this->applyPeriod(Client::where('assigned_to', $u->id))
                    ->whereHas('status', fn ($q) => $q->where('segment_type', 'converted'))
                    ->count();
                $comms = $this->applyPeriod(Communication::where('user_id', $u->id), 'communicated_at')->count();
                $doneFu = $this->applyPeriod(FollowUp::where('user_id', $u->id)->where('status', 'done'), 'due_at')->count();
                $overdueFu = FollowUp::where('user_id', $u->id)->where('status', 'pending')->where('due_at', '<', now())->count();

                return [
                    'name' => $u->name,
                    'role' => $u->role,
                    'total' => $total,
                    'converted' => $converted,
                    'rate' => $total > 0 ? round(($converted / $total) * 100, 1) : 0,
                    'comms' => $comms,
                    'done_fu' => $doneFu,
                    'overdue_fu' => $overdueFu,
                ];
            })
            : collect();

        $msgStats = [
            'sms_sent' => $this->applyPeriod(MessageLog::visibleTo($user)->where('channel', 'sms')->whereIn('status', ['sent', 'delivered']))->count(),
            'sms_failed' => $this->applyPeriod(MessageLog::visibleTo($user)->where('channel', 'sms')->where('status', 'failed'))->count(),
            'wa_sent' => $this->applyPeriod(MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'sent'))->count(),
            'wa_delivered' => $this->applyPeriod(MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'delivered'))->count(),
            'wa_read' => $this->applyPeriod(MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'read'))->count(),
            'wa_failed' => $this->applyPeriod(MessageLog::visibleTo($user)->where('channel', 'whatsapp')->where('status', 'failed'))->count(),
        ];

        return view('livewire.reports.index', [
            'categoryRows' => $categoryRows,
            'sourceRows' => $sourceRows,
            'ratingHistogram' => $ratingHistogram,
            'staffRows' => $staffRows,
            'msgStats' => $msgStats,
        ]);
    }
}
