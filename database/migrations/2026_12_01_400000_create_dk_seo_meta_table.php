<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dk_seo_meta', function (Blueprint $table) {
            $table->id();
            $table->string('seoable_type');
            $table->string('seoable_id', 64);
            $table->json('title')->nullable();
            $table->json('description')->nullable();
            $table->string('image', 2048)->nullable();
            $table->string('canonical', 2048)->nullable();
            $table->boolean('noindex')->default(false);
            $table->timestamps();
            $table->unique(['seoable_type', 'seoable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dk_seo_meta');
    }
};
