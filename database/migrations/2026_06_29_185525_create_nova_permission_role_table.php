<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nova_permission_role', function (Blueprint $table) {
            $table->id();

            $table->string('role_slug');
            $table->foreign('role_slug')
                ->references('slug')
                ->on('nova_roles')
                ->cascadeOnDelete();

            $table->foreignId('permission_id')
                ->constrained('nova_permissions')
                ->cascadeOnDelete();

            $table->timestamps();

            $table->unique(['role_slug', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nova_permission_role');
    }
};