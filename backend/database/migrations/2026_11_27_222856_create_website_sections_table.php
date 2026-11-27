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
    Schema::create('website_sections', function (Blueprint $table) {
        $table->id();

        $table->foreignId('website_generation_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->string('section_key');
        $table->string('section_name');

        $table->unsignedInteger('position')->default(0);

        $table->longText('html_content')->nullable();

        $table->json('content_data')->nullable();

        $table->string('status')->default('generated');

        $table->boolean('is_visible')->default(true);

        $table->timestamps();

        $table->unique(['website_generation_id', 'section_key']);
        $table->index(['website_generation_id', 'position']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_sections');
    }
};
