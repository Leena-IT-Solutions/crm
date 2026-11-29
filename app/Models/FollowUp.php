<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FollowUp extends Model
{
    protected $fillable = [
        'client_id',
        'user_id',
        'created_by',
        'communication_id',
        'campaign_id',
        'due_at',
        'channel',
        'purpose',
        'status',
        'completed_at',
        'reminded_at',
        'remarks',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
            'reminded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        $syncClientNextFollowUp = function (self $followUp) {
            $nextDue = static::where('client_id', $followUp->client_id)
                ->where('status', 'pending')
                ->orderBy('due_at')
                ->value('due_at');

            Client::withTrashed()
                ->where('id', $followUp->client_id)
                ->update(['next_follow_up_at' => $nextDue]);
        };

        static::saved($syncClientNextFollowUp);
        static::deleted($syncClientNextFollowUp);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->canViewAllClients()) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($user) {
            $q->where('user_id', $user->id)
                ->orWhereHas('client', fn (Builder $cq) => $cq->where('assigned_to', $user->id));
        });
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function communication(): BelongsTo
    {
        return $this->belongsTo(Communication::class);
    }
}
