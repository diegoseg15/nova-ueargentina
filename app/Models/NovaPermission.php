<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class NovaPermission extends Model
{
    protected $fillable = [
        'key',
        'module',
        'name',
        'description',
    ];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            NovaRole::class,
            'nova_permission_role',
            'permission_id',
            'role_slug'
        )->withTimestamps();
    }
}