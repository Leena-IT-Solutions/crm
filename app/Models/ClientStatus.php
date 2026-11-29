<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClientStatus extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'color',
        'segment_type',
        'sort_order',
        'is_default',
        'is_final',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_default' => 'boolean',
            'is_final' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $status) {
            if (empty($status->slug)) {
                $base = Str::slug($status->name) ?: 'status';
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->where('id', '!=', $status->id ?? 0)->exists()) {
                    $slug = $base . '-' . (++$i);
                }
                $status->slug = $slug;
            }
        });
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'status_id');
    }
}
