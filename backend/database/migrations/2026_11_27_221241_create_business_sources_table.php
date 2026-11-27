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
    Schema::create('business_sources', function (Blueprint $table) {
        $table->id();

        $table->foreignId('business_id')
              ->constrained()
              ->cascadeOnDelete();

        $table->string('source_type');
        $table->string('source_name');
        $table->text('source_url')->nullable();
        $table->string('file_path')->nullable();
        $table->string('mime_type')->nullable();

        $table->string('processing_status')->default('pending');

        $table->longText('extracted_text')->nullable();
        $table->text('error_message')->nullable();

        $table->json('metadata')->nullable();

        $table->timestamps();

        $table->index(['business_id', 'source_type']);
        $table->index('processing_status');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('business_sources');
    }
};
