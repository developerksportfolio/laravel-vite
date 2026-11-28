<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            // Buchungen sind Abrechnungsgrundlage – nie still mitlöschen.
            $table->foreignId('course_date_id')->constrained()->restrictOnDelete();
            $table->foreignId('participant_id')->constrained()->restrictOnDelete();
            $table->string('status', 20);
            $table->unsignedInteger('waitlist_position')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['course_date_id', 'participant_id']);
            $table->index(['course_date_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
