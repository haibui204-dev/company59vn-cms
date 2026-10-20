<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment', function (Blueprint $table) {
            $table->id('recruitment_id');
            $table->integer('cate')->default(0);
            $table->string('image_og', 255)->nullable();
            $table->date('deadline')->nullable();
            $table->integer('quantity')->default(1);
            $table->string('salary_range', 100)->nullable();
            $table->string('work_location', 255)->nullable();
            $table->integer('sort_order')->default(0);
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        Schema::create('recruitment_description', function (Blueprint $table) {
            $table->integer('recruitment_id');
            $table->integer('language_id');
            $table->string('title', 255);
            $table->string('department', 255)->nullable();
            $table->text('requirements')->nullable();
            $table->text('benefits')->nullable();
            $table->longText('description')->nullable();
            $table->string('pdf', 255)->nullable();
            $table->string('meta_title', 255)->nullable();
            $table->text('meta_description')->nullable();
            $table->string('meta_keyword', 255)->nullable();
            $table->string('meta_title_og', 255)->nullable();
            $table->text('meta_description_og')->nullable();
            $table->primary(['recruitment_id', 'language_id']);
            $table->timestamps();
        });

        Schema::create('recruitment_form', function (Blueprint $table) {
            $table->id('recruitment_form_id');
            $table->integer('recruitment_id');
            $table->string('file', 255);
            $table->string('title', 255)->nullable();
            $table->string('title1', 255)->nullable();
            $table->integer('stt')->default(0);
            $table->timestamps();
        });

        Schema::create('formtuyendung', function (Blueprint $table) {
            $table->id('formtuyendung_id');
            $table->integer('recruitment_id')->nullable();
            $table->string('fullname', 150);
            $table->string('phone', 50);
            $table->string('email', 100);
            $table->string('position', 255)->nullable();
            $table->string('cv_file', 255)->nullable();
            $table->text('note')->nullable();
            $table->tinyInteger('status')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('formtuyendung');
        Schema::dropIfExists('recruitment_form');
        Schema::dropIfExists('recruitment_description');
        Schema::dropIfExists('recruitment');
    }
};
