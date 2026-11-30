<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->enum('status', ['pending', 'published', 'rejected'])->default('published')->after('is_published');
            $table->string('rejected_reason', 500)->nullable()->after('status');
            $table->boolean('is_featured')->default(false)->after('rejected_reason');
            $table->boolean('is_breaking')->default(false)->after('is_featured');

            $table->index(['status', 'is_featured', 'is_breaking']);
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['status', 'is_featured', 'is_breaking']);
            $table->dropColumn(['status', 'rejected_reason', 'is_featured', 'is_breaking']);
        });
    }
};