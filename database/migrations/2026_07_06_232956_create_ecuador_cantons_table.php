<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ecuador_cantons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ecuador_province_id')
                ->constrained('ecuador_provinces')
                ->cascadeOnDelete();

            $table->string('code', 4)->unique();
            $table->string('name');
            $table->timestamps();

            $table->index('name');
            $table->index(['ecuador_province_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ecuador_cantons');
    }
};
