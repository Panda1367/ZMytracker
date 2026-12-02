<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('tracker_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status');
            $table->decimal('progress_current', 12, 2)->default(0);
            $table->decimal('progress_target', 12, 2)->nullable();
            $table->string('progress_unit')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['tracker_id', 'status']);
            $table->foreign('tracker_id')->references('id')->on('trackers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};
