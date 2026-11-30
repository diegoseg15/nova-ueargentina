<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institution extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function moodleConnections(): HasMany
    {
        return $this->hasMany(MoodleConnection::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}