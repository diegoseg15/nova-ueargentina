<?php

use App\Models\MoodleStudent;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('moodle_student_enrollments', function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(MoodleStudent::class)
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('period_category_id');
            $table->string('period_name');

            $table->unsignedBigInteger('course_category_id');
            $table->string('course_name');

            $table->unsignedBigInteger('subject_course_id');
            $table->string('subject_name');

            $table->string('status')->default('current');
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index([
                'period_category_id',
                'course_category_id',
                'subject_course_id',
            ], 'moodle_student_enrollment_academic_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moodle_student_enrollments');
    }
};