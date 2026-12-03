<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employer extends Model
{
    protected $guarded = [];

    public function demands(): HasMany
    {
        return $this->hasMany(Demand::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
