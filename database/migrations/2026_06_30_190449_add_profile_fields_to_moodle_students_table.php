<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('moodle_students', function (Blueprint $table) {
            $table->string('country_code', 5)->nullable()->after('idnumber');
            $table->string('personal_phone')->nullable()->after('country_code');
            $table->string('family_phone')->nullable()->after('personal_phone');
            $table->string('birth_place')->nullable()->after('family_phone');
            $table->date('birth_date')->nullable()->after('birth_place');
            $table->string('residence_place')->nullable()->after('birth_date');
            $table->string('occupation')->nullable()->after('residence_place');
            $table->string('occupation_other')->nullable()->after('occupation');
            $table->string('photo_path')->nullable()->after('occupation_other');
        });
    }

    public function down(): void
    {
        Schema::table('moodle_students', function (Blueprint $table) {
            $table->dropColumn([
                'country_code',
                'personal_phone',
                'family_phone',
                'birth_place',
                'birth_date',
                'residence_place',
                'occupation',
                'occupation_other',
                'photo_path',
            ]);
        });
    }
};