<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Delegation extends Model
{
    protected $guarded = [];

    protected $casts = [
        'event_date' => 'datetime',
        'confirmation_cutoff' => 'datetime',
        'employer_panel' => 'array',
    ];

    public function demand(): BelongsTo
    {
        return $this->belongsTo(Demand::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
