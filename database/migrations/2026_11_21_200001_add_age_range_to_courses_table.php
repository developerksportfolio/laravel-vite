<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            // Für den Altersfilter; null = keine Grenze.
            $table->unsignedTinyInteger('age_min')->nullable()->after('age_group');
            $table->unsignedTinyInteger('age_max')->nullable()->after('age_min');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['age_min', 'age_max']);
        });
    }
};
