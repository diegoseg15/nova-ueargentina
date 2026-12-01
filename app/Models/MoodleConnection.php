<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MoodleConnection extends Model
{
    protected $fillable = [
        'institution_id',
        'name',
        'host',
        'token',
        'student_role_id',
        'is_active',
        'last_checked_at',
        'last_status',
        'last_error',
    ];

    protected $hidden = [
        'token',
    ];

    protected $casts = [
        'token' => 'encrypted',
        'is_active' => 'boolean',
        'last_checked_at' => 'datetime',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(MoodleStudent::class, 'moodle_connection_id');
    }

    public function hasAssociatedPayments(): bool
    {
        return $this->students()->whereHas('payments')->exists();
    }

    public function setHostAttribute(string $value): void
    {
        $this->attributes['host'] = rtrim(trim($value), '/');
    }
}
