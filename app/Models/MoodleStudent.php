<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MoodleStudent extends Model
{
    protected $fillable = [
        'institution_id',
        'moodle_connection_id',
        'moodle_user_id',
        'firstname',
        'lastname',
        'fullname',
        'email',
        'username',
        'idnumber',
        'country_code',
        'personal_phone',
        'family_phone',
        'birth_place',
        'birth_date',
        'residence_place',
        'birth_city',
        'birth_province',
        'birth_country_code',
        'birth_country_name',
        'birth_province_code',
        'birth_province_name',
        'birth_canton_code',
        'birth_canton_name',
        'birth_city_code',
        'birth_city_name',

        'residence_country_code',
        'residence_country_name',
        'residence_province_code',
        'residence_province_name',
        'residence_canton_code',
        'residence_canton_name',
        'residence_city_code',
        'residence_city_name',
        'residence_city',
        'residence_province',
        'birth_place',
        'birth_date',
        'residence_place',
        'occupation',
        'occupation_other',
        'photo_path',
        'is_active',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'is_active' => 'boolean',
    ];
    public function enrollments(): HasMany
    {
        return $this->hasMany(MoodleStudentEnrollment::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class, 'moodle_student_id');
    }
}
