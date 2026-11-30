<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('institution_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('moodle_student_id')
                ->constrained('moodle_students')
                ->restrictOnDelete();

            $table->foreignId('payment_concept_id')
                ->nullable()
                ->constrained('payment_concepts')
                ->nullOnDelete();

            /*
             * El contexto académico se conserva en el pago para que
             * un cambio posterior en Moodle no altere el histórico.
             */
            $table->unsignedBigInteger('period_category_id')->nullable();
            $table->string('period_name')->nullable();

            $table->unsignedBigInteger('course_category_id')->nullable();
            $table->string('course_name')->nullable();

            $table->string('receipt_number')->nullable();

            $table->decimal('amount', 10, 2);
            $table->char('currency', 3)->default('USD');

            $table->date('payment_date');

            $table->string('payment_method', 40);
            $table->string('reference_number', 120)->nullable();

            $table->string('proof_path')->nullable();

            $table->text('notes')->nullable();

            $table->string('status', 20)->default('confirmed');

            $table->foreignId('registered_by')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('voided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();

            $table->timestamps();

            $table->unique([
                'institution_id',
                'receipt_number',
            ]);

            $table->index([
                'institution_id',
                'payment_date',
            ]);

            $table->index([
                'institution_id',
                'status',
            ]);

            $table->index([
                'moodle_student_id',
                'payment_date',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_payments');
    }
};