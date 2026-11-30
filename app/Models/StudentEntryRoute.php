<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentEntryRoute extends Model
{
    protected $fillable = [
        'institution_id',
        'moodle_connection_id',
        'period_category_id',
        'period_name',
        'course_category_id',
        'course_name',
        'subject_course_id',
        'subject_name',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function moodleConnection(): BelongsTo
    {
        return $this->belongsTo(MoodleConnection::class);
    }
}
