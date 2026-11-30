<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EcuadorCanton extends Model
{
    protected $fillable = [
        'ecuador_province_id',
        'legacy_id',
        'legacy_province_id',
        'code',
        'name',
        'canton_name',
        'city_name',
        'display_name',
    ];

    public function province(): BelongsTo
    {
        return $this->belongsTo(EcuadorProvince::class, 'ecuador_province_id');
    }
}