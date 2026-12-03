<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientCvSubmission extends Model
{
    protected $guarded = [];

    protected $casts = [
        'contacted_at' => 'datetime',
    ];
}
