<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CandidateDocument extends Model
{
    protected $guarded = [];

    protected $hidden = [
        'file_path',
    ];

    protected function casts(): array
    {
        return [
            'extracted_fields' => 'array',
            'metadata' => 'array',
            'mrz_data' => 'array',
            'is_current' => 'boolean',
            'issue_date' => 'date',
            'expiry_date' => 'date',
            'reviewed_at' => 'datetime',
            'correction_requested_at' => 'datetime',
            'expiry_notified_at' => 'datetime',
        ];
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(Candidate::class);
    }

    public function assignedVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_verifier_id');
    }

    public function parentDocument(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_document_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(self::class, 'parent_document_id')->orderByDesc('version');
    }

    public function verificationLogs(): HasMany
    {
        return $this->hasMany(DocumentVerificationLog::class)->latest('id');
    }
}
