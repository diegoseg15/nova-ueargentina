<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('moodle_students', function (Blueprint $table) {
            $table->string('birth_country_code', 5)->nullable()->after('family_phone');
            $table->string('birth_country_name')->nullable()->after('birth_country_code');

            $table->string('birth_province_code', 5)->nullable()->after('birth_place');
            $table->string('birth_province_name')->nullable()->after('birth_province_code');
            $table->string('birth_canton_code', 5)->nullable()->after('birth_province_name');
            $table->string('birth_canton_name')->nullable()->after('birth_canton_code');
            $table->string('birth_city_code', 5)->nullable()->after('birth_canton_name');
            $table->string('birth_city_name')->nullable()->after('birth_city_code');

            $table->string('residence_country_code', 5)->nullable()->after('birth_date');
            $table->string('residence_country_name')->nullable()->after('residence_country_code');

            $table->string('residence_province_code', 5)->nullable()->after('residence_place');
            $table->string('residence_province_name')->nullable()->after('residence_province_code');
            $table->string('residence_canton_code', 5)->nullable()->after('residence_province_name');
            $table->string('residence_canton_name')->nullable()->after('residence_canton_code');
            $table->string('residence_city_code', 5)->nullable()->after('residence_canton_name');
            $table->string('residence_city_name')->nullable()->after('residence_city_code');
        });
    }

    public function down(): void
    {
        Schema::table('moodle_students', function (Blueprint $table) {
            $table->dropColumn([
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
            ]);
        });
    }
};