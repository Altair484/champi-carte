<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('map_generations', function (Blueprint $table) {
            $table->id();
            $table->string('species');
            $table->string('status')->default('pending');
            $table->foreignId('geo_file_boundaries_id')->nullable()->constrained('geo_files')->nullOnDelete();
            $table->foreignId('geo_file_forest_id')->nullable()->constrained('geo_files')->nullOnDelete();
            $table->foreignId('geo_file_geology_id')->nullable()->constrained('geo_files')->nullOnDelete();
            $table->foreignId('geo_file_altitude_id')->nullable()->constrained('geo_files')->nullOnDelete();
            $table->string('html_map_path')->nullable();
            $table->string('png_map_path')->nullable();
            $table->text('processing_log')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('map_generations');
    }
};
