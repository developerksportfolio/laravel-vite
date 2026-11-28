<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_dates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('location_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained()->nullOnDelete();
            $table->date('starts_on')->index();
            $table->date('ends_on')->nullable();
            $table->date('cancel_until')->nullable();
            $table->unsignedTinyInteger('weekday')->nullable();
            $table->time('time_from')->nullable();
            $table->time('time_to')->nullable();
            $table->unsignedInteger('price_cents')->nullable();
            $table->unsignedSmallInteger('capacity')->default(0);
            $table->unsignedSmallInteger('extra_capacity')->default(0);
            $table->unsignedSmallInteger('waitlist_capacity')->default(0);
            $table->boolean('is_bookable_online')->default(true);
            $table->boolean('auto_advance_waitlist')->default(true);
            $table->unsignedSmallInteger('units')->nullable();
            $table->text('info')->nullable();
            $table->text('admin_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_dates');
    }
};
