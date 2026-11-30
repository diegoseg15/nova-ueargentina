<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('student_payments', function (Blueprint $table) {
            $table->uuid('request_uuid')
                ->nullable()
                ->after('receipt_number');

            $table->unique(
                ['institution_id', 'request_uuid'],
                'student_payments_institution_request_uuid_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('student_payments', function (Blueprint $table) {
            $table->dropUnique(
                'student_payments_institution_request_uuid_unique'
            );

            $table->dropColumn('request_uuid');
        });
    }
};