<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('geo_files', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('original_filename');
            $table->string('disk_path');
            $table->unsignedBigInteger('file_size');
            $table->string('mime_type')->nullable();
            $table->string('status')->default('ready');
            $table->json('metadata')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geo_files');
    }
};
