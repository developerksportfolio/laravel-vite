<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['pages', 'galleries', 'posts'] as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->boolean('is_published')->default(true)->index();
            });
        }
        Schema::table('posts', function (Blueprint $t) {
            $t->dateTime('publish_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('publish_at'));
        foreach (['pages', 'galleries', 'posts'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn('is_published'));
        }
    }
};
