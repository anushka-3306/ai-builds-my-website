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
    Schema::create('published_websites', function (Blueprint $table) {
        $table->id();

        $table->foreignId('business_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->foreignId('website_generation_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->string('slug')->unique();

        $table->string('domain')->nullable();

        $table->string('public_url')->nullable();

        $table->string('status')->default('draft');

        $table->timestamp('published_at')->nullable();

        $table->timestamp('unpublished_at')->nullable();

        $table->timestamps();

        $table->index(['business_id', 'status']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('published_websites');
    }
};
