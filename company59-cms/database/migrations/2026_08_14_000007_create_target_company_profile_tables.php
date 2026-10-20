<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Company Profiles (Overview, Mission, Vision)
        if (!Schema::hasTable('company_profiles')) {
            Schema::create('company_profiles', function (Blueprint $table) {
                $table->id();
                $table->string('code', 64)->unique();
                $table->unsignedBigInteger('featured_image_id')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('featured_image_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('company_profile_translations')) {
            Schema::create('company_profile_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_profile_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->longText('content');
                $table->timestamps();

                $table->unique(['company_profile_id', 'locale'], 'uk_prof_trans_locale');
                $table->foreign('company_profile_id')->references('id')->on('company_profiles')->onDelete('cascade');
            });
        }

        // 2. Capacity Reports (Audit & Financial PDFs)
        if (!Schema::hasTable('capacity_reports')) {
            Schema::create('capacity_reports', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('media_id');
                $table->string('file_version', 32)->default('2026.1');
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('media_id')->references('id')->on('media')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('capacity_report_translations')) {
            Schema::create('capacity_report_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('capacity_report_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->text('description')->nullable();
                $table->timestamps();

                $table->unique(['capacity_report_id', 'locale'], 'uk_cap_rep_locale');
                $table->foreign('capacity_report_id')->references('id')->on('capacity_reports')->onDelete('cascade');
            });
        }

        // 3. Equipment Fleet
        if (!Schema::hasTable('equipments')) {
            Schema::create('equipments', function (Blueprint $table) {
                $table->id();
                $table->string('category', 100);
                $table->unsignedBigInteger('media_id')->nullable();
                $table->unsignedInteger('quantity')->default(1);
                $table->string('origin', 100)->nullable();
                $table->string('operational_status', 100)->default('Hoạt động tốt 100%');
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('media_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('equipment_translations')) {
            Schema::create('equipment_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('equipment_id');
                $table->string('locale', 10);
                $table->string('name', 255);
                $table->text('specs')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();

                $table->unique(['equipment_id', 'locale'], 'uk_equip_trans_locale');
                $table->foreign('equipment_id')->references('id')->on('equipments')->onDelete('cascade');
            });
        }

        // 4. History Milestones (Timeline)
        if (!Schema::hasTable('history_milestones')) {
            Schema::create('history_milestones', function (Blueprint $table) {
                $table->id();
                $table->integer('year');
                $table->unsignedBigInteger('media_id')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['year', 'sort_order']);
                $table->foreign('media_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('history_milestone_translations')) {
            Schema::create('history_milestone_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('milestone_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->text('summary');
                $table->timestamps();

                $table->unique(['milestone_id', 'locale'], 'uk_milestone_locale');
                $table->foreign('milestone_id')->references('id')->on('history_milestones')->onDelete('cascade');
            });
        }

        // 5. Leadership Members
        if (!Schema::hasTable('leadership_members')) {
            Schema::create('leadership_members', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('avatar_id')->nullable();
                $table->string('military_rank', 100);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('avatar_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('leadership_member_translations')) {
            Schema::create('leadership_member_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('member_id');
                $table->string('locale', 10);
                $table->string('fullname', 150);
                $table->string('position', 255);
                $table->text('bio')->nullable();
                $table->timestamps();

                $table->unique(['member_id', 'locale'], 'uk_lead_trans_locale');
                $table->foreign('member_id')->references('id')->on('leadership_members')->onDelete('cascade');
            });
        }

        // 6. Subsidiaries (Member Units)
        if (!Schema::hasTable('subsidiaries')) {
            Schema::create('subsidiaries', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 191)->unique();
                $table->unsignedBigInteger('logo_id')->nullable();
                $table->unsignedBigInteger('image_id')->nullable();
                $table->string('region', 32)->default('mien-bac');
                $table->string('phone', 50)->nullable();
                $table->string('email', 100)->nullable();
                $table->string('website', 255)->nullable();
                $table->string('address', 255)->nullable();
                $table->integer('established_year')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('logo_id')->references('id')->on('media')->onDelete('set null');
                $table->foreign('image_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('subsidiary_translations')) {
            Schema::create('subsidiary_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('subsidiary_id');
                $table->string('locale', 10);
                $table->string('name', 255);
                $table->text('short_intro')->nullable();
                $table->longText('description')->nullable();
                $table->text('key_projects')->nullable();
                $table->timestamps();

                $table->unique(['subsidiary_id', 'locale'], 'uk_sub_trans_locale');
                $table->foreign('subsidiary_id')->references('id')->on('subsidiaries')->onDelete('cascade');
            });
        }

        // 7. Hero Slides
        if (!Schema::hasTable('hero_slides')) {
            Schema::create('hero_slides', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('media_id');
                $table->string('link_url', 255)->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('media_id')->references('id')->on('media')->onDelete('cascade');
            });
        }

        if (!Schema::hasTable('hero_slide_translations')) {
            Schema::create('hero_slide_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('hero_slide_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->string('subtitle', 255)->nullable();
                $table->string('button_text', 100)->nullable();
                $table->timestamps();

                $table->unique(['hero_slide_id', 'locale'], 'uk_slide_trans_locale');
                $table->foreign('hero_slide_id')->references('id')->on('hero_slides')->onDelete('cascade');
            });
        }

        // 8. Video Showcases
        if (!Schema::hasTable('video_showcases')) {
            Schema::create('video_showcases', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('thumbnail_media_id')->nullable();
                $table->string('video_url', 512);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->foreign('thumbnail_media_id')->references('id')->on('media')->onDelete('set null');
            });
        }

        if (!Schema::hasTable('video_showcase_translations')) {
            Schema::create('video_showcase_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('video_showcase_id');
                $table->string('locale', 10);
                $table->string('title', 255);
                $table->text('description')->nullable();
                $table->timestamps();

                $table->unique(['video_showcase_id', 'locale'], 'uk_vid_trans_locale');
                $table->foreign('video_showcase_id')->references('id')->on('video_showcases')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('video_showcase_translations');
        Schema::dropIfExists('video_showcases');
        Schema::dropIfExists('hero_slide_translations');
        Schema::dropIfExists('hero_slides');
        Schema::dropIfExists('subsidiary_translations');
        Schema::dropIfExists('subsidiaries');
        Schema::dropIfExists('leadership_member_translations');
        Schema::dropIfExists('leadership_members');
        Schema::dropIfExists('history_milestone_translations');
        Schema::dropIfExists('history_milestones');
        Schema::dropIfExists('equipment_translations');
        Schema::dropIfExists('equipments');
        Schema::dropIfExists('capacity_report_translations');
        Schema::dropIfExists('capacity_reports');
        Schema::dropIfExists('company_profile_translations');
        Schema::dropIfExists('company_profiles');
    }
};
