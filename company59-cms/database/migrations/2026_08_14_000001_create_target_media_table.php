<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('media')) {
            Schema::create('media', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->string('disk', 32)->default('public');
                $table->string('file_path', 512);
                $table->string('file_name', 255);
                $table->string('mime_type', 128)->default('application/octet-stream');
                $table->unsignedBigInteger('file_size')->default(0);
                $table->unsignedInteger('width')->nullable();
                $table->unsignedInteger('height')->nullable();
                $table->string('alt_text', 255)->nullable();
                $table->string('title', 255)->nullable();
                $table->timestamps();

                $table->index(['disk', 'file_path']);
                $table->index('mime_type');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media');
    }
};
