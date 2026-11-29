<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'company',
        'mobile',
        'alt_mobile',
        'whatsapp_number',
        'email',
        'address',
        'city',
        'state',
        'pincode',
        'source_id',
        'status_id',
        'assigned_to',
        'created_by',
        'interest_rating',
        'interest_rating_manual',
        'conversion_score',
        'conversion_probability',
        'conversion_manual',
        'suggested_status_id',
        'suggested_reason',
        'deal_value',
        'do_not_contact',
        'last_contacted_at',
        'next_follow_up_at',
        'converted_at',
        'notes',
    ];

    protected $appends = [
        'conversion_band',
    ];

    protected function casts(): array
    {
        return [
            'interest_rating' => 'integer',
            'interest_rating_manual' => 'boolean',
            'conversion_score' => 'integer',
            'conversion_probability' => 'integer',
            'conversion_manual' => 'boolean',
            'deal_value' => 'decimal:2',
            'do_not_contact' => 'boolean',
            'last_contacted_at' => 'datetime',
            'next_follow_up_at' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    public static function normalizePhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }
        $digits = preg_replace('/[^0-9]/', '', $phone);
        if ($digits === '') {
            return null;
        }
        // Normalize +91XXXXXXXXXX (12 digits starting with 91) to 10-digit Indian mobile when applicable
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }

        return $digits;
    }

    public static function findByAnyPhone(?string $phone, ?int $ignoreId = null): ?self
    {
        $clean = static::normalizePhone($phone);
        if (! $clean) {
            return null;
        }

        return static::withTrashed()
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->where(function (Builder $q) use ($clean) {
                $q->where('mobile', $clean)
                    ->orWhere('alt_mobile', $clean)
                    ->orWhere('whatsapp_number', $clean);
            })
            ->first();
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! $user || $user->canViewAllClients()) {
            return $query;
        }

        return $query->where('assigned_to', $user->id);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(ClientCategory::class, 'client_category')
            ->withPivot('is_primary')
            ->withTimestamps()
            ->orderByPivot('is_primary', 'desc');
    }

    public function syncCategoriesWithPrimary(array $categoryIds, ?int $primaryCategoryId = null): void
    {
        $ids = collect($categoryIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            $this->categories()->detach();

            return;
        }

        $primary = ($primaryCategoryId && $ids->contains($primaryCategoryId))
            ? $primaryCategoryId
            : $ids->first();

        $syncPayload = [];
        foreach ($ids as $id) {
            $syncPayload[$id] = ['is_primary' => $id === $primary];
        }

        $this->categories()->sync($syncPayload);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(ClientStatus::class, 'status_id');
    }

    public function suggestedStatus(): BelongsTo
    {
        return $this->belongsTo(ClientStatus::class, 'suggested_status_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ClientSource::class, 'source_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function communications(): HasMany
    {
        return $this->hasMany(Communication::class)->orderByDesc('communicated_at');
    }

    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class)->orderBy('due_at');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ClientStatusHistory::class)->orderByDesc('created_at');
    }

    public function messageLogs(): HasMany
    {
        return $this->hasMany(MessageLog::class)->orderByDesc('created_at');
    }

    public function getConversionBandAttribute(): string
    {
        return match (true) {
            $this->conversion_score >= 7 => 'Hot',
            $this->conversion_score >= 4 => 'Warm',
            default => 'Cold',
        };
    }

    public function getWhatsappPhoneAttribute(): string
    {
        $raw = $this->whatsapp_number ?: $this->mobile;
        $digits = preg_replace('/[^0-9]/', '', (string) $raw);
        if (strlen($digits) === 10) {
            return '91' . $digits;
        }

        return $digits;
    }
}
