<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'newsletter_subscribers', 'vouchers'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->string('locale', 5)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['users', 'newsletter_subscribers', 'vouchers'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropColumn('locale');
            });
        }
    }
};
