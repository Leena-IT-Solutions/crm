<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ClientSource extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'color',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $source) {
            if (empty($source->slug)) {
                $base = Str::slug($source->name) ?: 'source';
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->where('id', '!=', $source->id ?? 0)->exists()) {
                    $slug = $base . '-' . (++$i);
                }
                $source->slug = $slug;
            }
        });
    }

    public function clients(): HasMany
    {
        return $this->hasMany(Client::class, 'source_id');
    }
}
