<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('title');
            $table->string('slug');
            $table->longText('body')->nullable();
            $table->string('image_path')->nullable();
            $table->date('published_on');
            $table->timestamps();
            $table->unique(['type', 'slug']);
            $table->index(['type', 'published_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
