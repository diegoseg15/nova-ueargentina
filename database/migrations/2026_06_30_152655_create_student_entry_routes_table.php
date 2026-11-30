<?php

use App\Models\Institution;
use App\Models\MoodleConnection;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_entry_routes', function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(Institution::class)
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignIdFor(MoodleConnection::class)
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('period_category_id');
            $table->string('period_name');

            $table->unsignedBigInteger('course_category_id');
            $table->string('course_name');

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique([
                'institution_id',
                'moodle_connection_id',
                'period_category_id',
                'course_category_id',
            ], 'student_entry_routes_unique');

            $table->index([
                'institution_id',
                'moodle_connection_id',
                'is_active',
            ], 'student_entry_routes_filter_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_entry_routes');
    }
};