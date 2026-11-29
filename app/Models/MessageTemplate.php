<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageTemplate extends Model
{
    protected $fillable = [
        'name',
        'channel',
        'body',
        'provider_template_id',
        'language_code',
        'variables',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'variables' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $tpl) {
            preg_match_all('/\{([a-zA-Z0-9_]+)\}/', (string) $tpl->body, $matches);
            $tpl->variables = array_values(array_unique($matches[1] ?? []));
        });
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class, 'template_id');
    }
}
