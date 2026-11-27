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
    Schema::create('website_generations', function (Blueprint $table) {
        $table->id();

        $table->foreignId('business_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->unsignedInteger('version');

        $table->string('status')->default('pending');

        $table->text('generation_prompt')->nullable();

        $table->json('design_config')->nullable();

        $table->longText('generated_html')->nullable();

        $table->text('error_message')->nullable();

        $table->timestamp('started_at')->nullable();
        $table->timestamp('completed_at')->nullable();

        $table->timestamps();

        $table->unique(['business_id', 'version']);
        $table->index('status');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('website_generations');
    }
};
