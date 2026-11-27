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
    Schema::create('fact_conflict_items', function (Blueprint $table) {
        $table->id();

        $table->foreignId('fact_conflict_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->foreignId('extracted_fact_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->timestamps();

        $table->unique(['fact_conflict_id', 'extracted_fact_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fact_conflict_items');
    }
};
