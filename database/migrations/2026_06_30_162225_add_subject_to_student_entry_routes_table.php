<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_entry_routes', function (Blueprint $table) {
            $table->unsignedBigInteger('subject_course_id')->nullable()->after('course_name');
            $table->string('subject_name')->nullable()->after('subject_course_id');
        });

        Schema::table('student_entry_routes', function (Blueprint $table) {
            $table->dropUnique('student_entry_routes_unique');

            $table->unique([
                'institution_id',
                'moodle_connection_id',
                'period_category_id',
                'course_category_id',
                'subject_course_id',
            ], 'student_entry_routes_unique');
        });
    }

    public function down(): void
    {
        Schema::table('student_entry_routes', function (Blueprint $table) {
            $table->dropUnique('student_entry_routes_unique');

            $table->unique([
                'institution_id',
                'moodle_connection_id',
                'period_category_id',
                'course_category_id',
            ], 'student_entry_routes_unique');

            $table->dropColumn([
                'subject_course_id',
                'subject_name',
            ]);
        });
    }
};