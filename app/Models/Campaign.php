<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    protected $fillable = [
        'name',
        'channel',
        'delivery_mode',
        'sender_scope',
        'template_id',
        'audience_filters',
        'frequency',
        'interval_days',
        'send_time',
        'start_at',
        'end_at',
        'last_run_at',
        'next_run_at',
        'pending_phone_batch_at',
        'runs_count',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'audience_filters' => 'array',
            'interval_days' => 'integer',
            'start_at' => 'date',
            'end_at' => 'date',
            'last_run_at' => 'datetime',
            'next_run_at' => 'datetime',
            'pending_phone_batch_at' => 'datetime',
            'runs_count' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(MessageTemplate::class, 'template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class, 'campaign_id');
    }

    /**
     * Build the eligible Client query matching this campaign's audience_filters,
     * excluding Do Not Contact and final Lost/DNC segments.
     */
    public static function buildAudienceQuery(array $filters = []): Builder
    {
        $query = Client::query()
            ->where('do_not_contact', false)
            ->where(function (Builder $q) {
                $q->whereNull('status_id')
                    ->orWhereHas('status', fn (Builder $sq) => $sq->where('segment_type', '!=', 'dnc'));
            });

        $catIds = array_values(array_filter(array_map('intval', (array) ($filters['category_ids'] ?? []))));
        if (! empty($catIds)) {
            $match = $filters['category_match'] ?? 'any';
            if ($match === 'all') {
                foreach ($catIds as $cid) {
                    $query->whereHas('categories', fn (Builder $q) => $q->where('client_categories.id', $cid));
                }
            } else {
                $query->whereHas('categories', fn (Builder $q) => $q->whereIn('client_categories.id', $catIds));
            }
        }

        $statusIds = array_values(array_filter(array_map('intval', (array) ($filters['status_ids'] ?? []))));
        if (! empty($statusIds)) {
            $query->whereIn('status_id', $statusIds);
        }

        if (isset($filters['min_rating']) && $filters['min_rating'] !== '' && $filters['min_rating'] !== null) {
            $query->where('interest_rating', '>=', (int) $filters['min_rating']);
        }

        if (isset($filters['max_rating']) && $filters['max_rating'] !== '' && $filters['max_rating'] !== null) {
            $query->where('interest_rating', '<=', (int) $filters['max_rating']);
        }

        if (! empty($filters['conversion_band'])) {
            match (strtolower((string) $filters['conversion_band'])) {
                'hot' => $query->where('conversion_score', '>=', 7),
                'warm' => $query->whereBetween('conversion_score', [4, 6]),
                'cold' => $query->where('conversion_score', '<=', 3),
                default => null,
            };
        }

        if (! empty($filters['city'])) {
            $query->where('city', 'like', '%' . trim((string) $filters['city']) . '%');
        }

        if (! empty($filters['assigned_to'])) {
            $query->where('assigned_to', (int) $filters['assigned_to']);
        }

        return $query;
    }

    /**
     * Build the audience query scoped to a specific user executing the campaign from their phone.
     */
    public function buildPhoneAudienceForUser(User $user): Builder
    {
        $query = self::buildAudienceQuery($this->audience_filters ?? []);

        if ($this->sender_scope === 'assigned_only' || ! $user->canViewAllClients()) {
            $query->where('assigned_to', $user->id);
        }

        return $query;
    }

    public function calculateNextRunAt(?Carbon $from = null): ?Carbon
    {
        $ref = ($from ?? now())->copy();
        [$hour, $minute] = array_pad(explode(':', $this->send_time ?: '10:00'), 2, '00');

        if (! $this->last_run_at) {
            $initial = Carbon::parse($this->start_at->format('Y-m-d'))->setTime((int) $hour, (int) $minute);
            if ($initial->lt($ref) && $this->frequency !== 'once') {
                $todaySlot = $ref->copy()->setTime((int) $hour, (int) $minute);

                return $todaySlot->gte($ref) ? $todaySlot : $todaySlot->addDay();
            }

            return $initial;
        }

        if ($this->frequency === 'once') {
            return null;
        }

        $next = match ($this->frequency) {
            'daily' => $ref->copy()->addDay(),
            'weekly' => $ref->copy()->addWeek(),
            'every_n_days' => $ref->copy()->addDays(max(1, (int) ($this->interval_days ?: 3))),
            'monthly' => $ref->copy()->addMonth(),
            default => $ref->copy()->addWeek(),
        };

        $next->setTime((int) $hour, (int) $minute, 0);

        if ($this->end_at && $next->startOfDay()->gt($this->end_at->startOfDay())) {
            return null;
        }

        return $next;
    }
}
