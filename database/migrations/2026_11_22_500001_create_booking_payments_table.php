<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('price_cents')->nullable()->after('source');
        });

        // Bestehende Buchungen übernehmen den aktuellen Terminpreis.
        DB::statement('UPDATE bookings b JOIN course_dates d ON d.id = b.course_date_id SET b.price_cents = d.price_cents');

        Schema::create('booking_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->unsignedInteger('amount_cents');
            $table->string('method', 50)->nullable();
            $table->date('booked_on');
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_payments');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('price_cents');
        });
    }
};
