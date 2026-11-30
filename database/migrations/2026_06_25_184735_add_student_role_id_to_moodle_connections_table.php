<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('moodle_connections', function (Blueprint $table) {
            $table->unsignedInteger('student_role_id')->default(5)->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('moodle_connections', function (Blueprint $table) {
            $table->dropColumn('student_role_id');
        });
    }
};