<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OutboxMessage extends Model
{
    protected $guarded = [];

    protected $casts = [
        'cost_pkr' => 'decimal:2',
    ];
}
