<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidate extends Model
{
    protected $guarded = [];

    protected $hidden = [
        'cnic_hash',
        'cnic_hash_version',
    ];

    protected $casts = [
        'sub_trades' => 'array',
        'preferred_countries' => 'array',
        'skills' => 'array',
        'certifications' => 'array',
        'whatsapp_opt_in' => 'boolean',
        'consent_at' => 'datetime',
        'nadra_checked_at' => 'datetime',
        'account_contact_verified_at' => 'datetime',
        'account_ownership_verified_at' => 'datetime',
        'identity_verified_at' => 'datetime',
        'passport_expiry' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CandidateDocument::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
