<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trainer_billings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->foreignId('course_date_id')->nullable()->constrained()->nullOnDelete();
            $table->char('period', 7);
            $table->unsignedSmallInteger('units');
            $table->decimal('hours_per_unit', 5, 2);
            $table->unsignedInteger('hourly_wage_cents');
            $table->decimal('value_factor', 5, 2)->default(1);
            $table->unsignedInteger('amount_cents');
            $table->string('status', 20)->index();
            $table->text('note')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['trainer_id', 'course_date_id', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_billings');
    }
};
