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
    Schema::create('extracted_facts', function (Blueprint $table) {
        $table->id();

        $table->foreignId('business_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->foreignId('business_source_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->string('fact_key');
        $table->longText('fact_value');

        $table->decimal('confidence_score', 5, 4)->nullable();

        $table->string('verification_status')->default('pending');

        $table->timestamps();

        $table->index(['business_id', 'fact_key']);
        $table->index('verification_status');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('extracted_facts');
    }
};
