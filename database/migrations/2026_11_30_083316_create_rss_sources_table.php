<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rss_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('logo_url', 500)->nullable();
            $table->string('url', 500);
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->enum('publish_mode', ['auto', 'pending'])->default('auto');

            
            $table->string('title_selector', 255)->nullable();
            $table->string('summary_selector', 255)->nullable();
            $table->string('content_selector', 255)->nullable();
            $table->string('image_selector', 255)->nullable();
            $table->text('strip_selectors')->nullable();

            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rss_sources');
    }
};
