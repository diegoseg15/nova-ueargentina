<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MoodleStudentEnrollment extends Model
{
    protected $fillable = [
        'moodle_student_id',
        'period_category_id',
        'period_name',
        'course_category_id',
        'course_name',
        'subject_course_id',
        'subject_name',
        'status',
        'enrolled_at',
        'completed_at',
    ];

    protected $casts = [
        'enrolled_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(MoodleStudent::class, 'moodle_student_id');
    }
}