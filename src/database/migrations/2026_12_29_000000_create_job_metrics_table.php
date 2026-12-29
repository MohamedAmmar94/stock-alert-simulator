<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_metrics', function (Blueprint $table) {
            $table->id();
            $table->double('queued_at');
            $table->double('finished_at');
            $table->double('wait_ms');
            $table->double('processing_ms');
            $table->double('total_ms');
            $table->unsignedInteger('matched');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_metrics');
    }
};
