<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrier extends Model
{
    protected $fillable = ['name', 'phone', 'identity_number', 'notes'];

    public function dispatches(): HasMany
    {
        return $this->hasMany(Dispatch::class);
    }
}
