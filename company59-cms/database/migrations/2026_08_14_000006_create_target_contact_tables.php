<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Contact Locations (Headquarters & Offices)
        if (!Schema::hasTable('contact_locations')) {
            Schema::create('contact_locations', function (Blueprint $table) {
                $table->id();
                $table->boolean('is_headquarters')->default(false);
                $table->string('phone', 50);
                $table->string('fax', 50)->nullable();
                $table->string('email', 100);
                $table->text('map_iframe_url')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Contact Location Translations
        if (!Schema::hasTable('contact_location_translations')) {
            Schema::create('contact_location_translations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('location_id');
                $table->string('locale', 10);
                $table->string('name', 255);
                $table->string('address', 255);
                $table->timestamps();

                $table->unique(['location_id', 'locale'], 'uk_location_locale');
                $table->foreign('location_id')->references('id')->on('contact_locations')->onDelete('cascade');
            });
        }

        // 3. Contact Enquiries
        if (!Schema::hasTable('contact_enquiries')) {
            Schema::create('contact_enquiries', function (Blueprint $table) {
                $table->id();
                $table->string('fullname', 150);
                $table->string('email', 100);
                $table->string('phone', 50)->nullable();
                $table->string('subject', 255)->default('Liên hệ từ website');
                $table->text('message');
                $table->string('ip_address', 45)->nullable();
                $table->enum('status', ['unread', 'read', 'replied', 'archived'])->default('unread');
                $table->text('admin_notes')->nullable();
                $table->timestamps();

                $table->index(['status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_enquiries');
        Schema::dropIfExists('contact_location_translations');
        Schema::dropIfExists('contact_locations');
    }
};
