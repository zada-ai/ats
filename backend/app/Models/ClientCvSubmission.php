<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientCvSubmission extends Model
{
    protected $guarded = [];

    protected $casts = [
        'contacted_at' => 'datetime',
        'account_ownership_verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
