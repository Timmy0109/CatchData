<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scraper_triggers', function (Blueprint $table) {
            $table->id();
            $table->enum('status', ['pending', 'running', 'done', 'failed'])->default('pending');
            $table->string('triggered_by', 64)->default('web');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->text('error_message')->nullable();
            $table->integer('total_rows')->default(0);
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scraper_triggers');
    }
};
