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
        Schema::create('moodle_students', function (Blueprint $table) {
            $table->id();

            $table->foreignIdFor(Institution::class)
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignIdFor(MoodleConnection::class)
                ->constrained()
                ->cascadeOnDelete();

            $table->unsignedBigInteger('moodle_user_id');

            $table->string('firstname');
            $table->string('lastname');
            $table->string('fullname');
            $table->string('email');
            $table->string('username')->nullable();
            $table->string('idnumber')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique(['moodle_connection_id', 'moodle_user_id']);
            $table->unique(['moodle_connection_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('moodle_students');
    }
};