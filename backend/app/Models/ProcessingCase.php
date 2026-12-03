<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcessingCase extends Model
{
    protected $guarded = [];

    protected $casts = [
        'offer_accepted_at' => 'datetime',
        'medical_expiry' => 'date',
        'departure_date' => 'datetime',
        'arrival_confirmed_at' => 'datetime',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function demand(): BelongsTo
    {
        return $this->belongsTo(Demand::class);
    }
}
