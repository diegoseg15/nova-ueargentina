<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentPayment extends Model
{
    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_VOIDED = 'voided';

    protected $fillable = [
        'institution_id',
        'moodle_student_id',
        'payment_concept_id',

        'period_category_id',
        'period_name',
        'course_category_id',
        'course_name',

        'receipt_number',
        'request_uuid',

        'amount',
        'currency',
        'payment_date',
        'payment_method',
        'reference_number',
        'document_date',

        'proof_path',
        'notes',

        'status',

        'registered_by',
        'updated_by',

        'voided_by',
        'voided_at',
        'void_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_date' => 'date',
        'document_date' => 'date',
        'voided_at' => 'datetime',
    ];

    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(
            MoodleStudent::class,
            'moodle_student_id'
        );
    }

    public function concept(): BelongsTo
    {
        return $this->belongsTo(
            PaymentConcept::class,
            'payment_concept_id'
        );
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'registered_by'
        );
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'voided_by'
        );
    }
}