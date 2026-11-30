<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('moodle_students', function (Blueprint $table) {
            $table->string('birth_city')->nullable()->after('birth_place');
            $table->string('birth_province')->nullable()->after('birth_city');

            $table->string('residence_city')->nullable()->after('residence_place');
            $table->string('residence_province')->nullable()->after('residence_city');
        });
    }

    public function down(): void
    {
        Schema::table('moodle_students', function (Blueprint $table) {
            $table->dropColumn([
                'birth_city',
                'birth_province',
                'residence_city',
                'residence_province',
            ]);
        });
    }
};