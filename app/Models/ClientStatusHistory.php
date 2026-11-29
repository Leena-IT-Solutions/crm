<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientStatusHistory extends Model
{
    protected $fillable = [
        'client_id',
        'from_status_id',
        'to_status_id',
        'changed_by',
        'remark',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function fromStatus(): BelongsTo
    {
        return $this->belongsTo(ClientStatus::class, 'from_status_id');
    }

    public function toStatus(): BelongsTo
    {
        return $this->belongsTo(ClientStatus::class, 'to_status_id');
    }

    public function changer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
