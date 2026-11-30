<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE ecuador_cantons MODIFY code VARCHAR(5) NOT NULL');

        Schema::table('ecuador_cantons', function (Blueprint $table) {
            $table->unsignedInteger('legacy_id')->nullable()->after('id');
            $table->unsignedInteger('legacy_province_id')->nullable()->after('ecuador_province_id');

            $table->string('canton_name')->nullable()->after('code');
            $table->string('city_name')->nullable()->after('canton_name');
            $table->string('display_name')->nullable()->after('city_name');

            $table->index('canton_name');
            $table->index('city_name');
        });
    }

    public function down(): void
    {
        Schema::table('ecuador_cantons', function (Blueprint $table) {
            $table->dropIndex(['canton_name']);
            $table->dropIndex(['city_name']);

            $table->dropColumn([
                'legacy_id',
                'legacy_province_id',
                'canton_name',
                'city_name',
                'display_name',
            ]);
        });

        DB::statement('ALTER TABLE ecuador_cantons MODIFY code VARCHAR(4) NOT NULL');
    }
};