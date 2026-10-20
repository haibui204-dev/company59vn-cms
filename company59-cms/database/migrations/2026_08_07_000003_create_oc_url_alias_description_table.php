<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('url_alias_description', function (Blueprint $table) {
            $table->id('url_alias_id');
            $table->string('query', 255);
            $table->string('link_than_thien', 255)->index();
            $table->integer('language_id')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('url_alias_description');
    }
};
