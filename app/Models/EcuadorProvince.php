<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EcuadorProvince extends Model
{
    protected $fillable = [
        'code',
        'name',
    ];

    public function cantons(): HasMany
    {
        return $this->hasMany(EcuadorCanton::class);
    }
}
