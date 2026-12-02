<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trackers', function (Blueprint $table) {
            $table->string('cover_path')->nullable();
            $table->text('review')->nullable();
        });

        Schema::table('entries', function (Blueprint $table) {
            $table->string('cover_path')->nullable();
            $table->text('review')->nullable();
            $table->unsignedSmallInteger('seasons')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('entries', function (Blueprint $table) {
            $table->dropColumn(['cover_path', 'review', 'seasons']);
        });

        Schema::table('trackers', function (Blueprint $table) {
            $table->dropColumn(['cover_path', 'review']);
        });
    }
};
