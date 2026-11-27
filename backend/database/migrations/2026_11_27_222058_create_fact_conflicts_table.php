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
    Schema::create('fact_conflicts', function (Blueprint $table) {
        $table->id();

        $table->foreignId('business_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->string('fact_key');

        $table->string('status')->default('open');

        $table->foreignId('resolved_fact_id')
              ->nullable()
              ->constrained('extracted_facts')
              ->nullOnDelete();

        $table->text('resolution_note')->nullable();

        $table->timestamp('resolved_at')->nullable();

        $table->timestamps();

        $table->index(['business_id', 'fact_key']);
        $table->index('status');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_conflicts');
    }
};
