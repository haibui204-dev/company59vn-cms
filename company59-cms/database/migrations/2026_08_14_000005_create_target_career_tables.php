<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Job Positions
        if (!Schema::hasTable('job_positions')) {
            Schema::create('job_positions', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 191)->unique();
                $table->unsignedInteger('quantity')->default(1);
                $table->string('salary_range', 100)->nullable();
                $table->string('work_location', 255)->default('Hà Nội');
                $table->date('deadline')->nullable();
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->index(['is_active', 'deadline']);
            });
        }

        // 2. Job Position Translations
        if (!Schema::hasTable('job_position_translations')) {
            Schema::create('job_position_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('job_position_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->string('department', 255)->nullable();
                $table->text('requirements')->nullable();
                $table->text('benefits')->nullable();
                $table->longText('description')->nullable();
                $table->timestamps();

                $table->unique(['job_position_id', 'locale'], 'uk_job_locale');
                $table->foreign('job_position_id')->references('id')->on('job_positions')->onDelete('cascade');
            });
        }

        // 3. Job Applications
        if (!Schema::hasTable('job_applications')) {
            Schema::create('job_applications', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('job_position_id')->nullable();
                $table->string('fullname', 150);
                $table->string('email', 100);
                $table->string('phone', 50);
                $table->unsignedBigInteger('cv_media_id')->nullable();
                $table->text('cover_letter')->nullable();
                $table->enum('status', ['new', 'reviewing', 'interviewed', 'accepted', 'rejected'])->default('new');
                $table->text('reviewer_notes')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
                $table->foreign('job_position_id')->references('id')->on('job_positions')->onDelete('set null');
                $table->foreign('cv_media_id')->references('id')->on('media')->onDelete('restrict');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
        Schema::dropIfExists('job_position_translations');
        Schema::dropIfExists('job_positions');
    }
};
