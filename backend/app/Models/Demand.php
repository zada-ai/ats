<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Demand extends Model
{
    protected $guarded = [];

    protected $casts = [
        'required_skills' => 'array',
        'required_certs' => 'array',
        'valid_until' => 'datetime',
        'last_synced_at' => 'datetime',
    ];

    public function employer(): BelongsTo
    {
        return $this->belongsTo(Employer::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function delegations(): HasMany
    {
        return $this->hasMany(Delegation::class);
    }
}
