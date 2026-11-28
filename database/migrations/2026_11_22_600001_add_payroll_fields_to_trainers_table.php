<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->unsignedInteger('hourly_wage_cents')->nullable()->after('bio');
            $table->integer('opening_balance_cents')->default(0)->after('hourly_wage_cents');
            $table->string('account_holder')->nullable()->after('opening_balance_cents');
            $table->text('iban')->nullable()->after('account_holder');
            $table->text('bic')->nullable()->after('iban');
        });
    }

    public function down(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->dropColumn(['hourly_wage_cents', 'opening_balance_cents', 'account_holder', 'iban', 'bic']);
        });
    }
};
