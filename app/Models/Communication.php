<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Communication extends Model
{
    protected $fillable = [
        'client_id',
        'user_id',
        'channel',
        'direction',
        'summary',
        'outcome',
        'response_rating',
        'duration_seconds',
        'communicated_at',
    ];

    protected function casts(): array
    {
        return [
            'response_rating' => 'integer',
            'duration_seconds' => 'integer',
            'communicated_at' => 'datetime',
        ];
    }

    public static function ratingLabel(?int $rating): string
    {
        if ($rating === null) {
            return 'Unrated';
        }

        return match (true) {
            $rating === 0 => 'No Response / Wrong No.',
            $rating <= 3 => 'Not Interested',
            $rating <= 6 => 'Neutral / Thinking',
            $rating <= 8 => 'Interested',
            default => 'Ready to Buy',
        };
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->canViewAllClients()) {
            return $query;
        }

        return $query->whereHas('client', fn (Builder $q) => $q->where('assigned_to', $user->id));
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
