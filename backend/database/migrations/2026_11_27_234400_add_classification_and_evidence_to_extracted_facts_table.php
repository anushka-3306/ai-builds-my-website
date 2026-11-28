<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('extracted_facts', function (Blueprint $table) {
            $table->string('classification')
                ->default('needs_review')
                ->after('fact_value');

            $table->text('evidence_excerpt')
                ->nullable()
                ->after('classification');
        });
    }

    public function down(): void
    {
        Schema::table('extracted_facts', function (Blueprint $table) {
            $table->dropColumn(['classification', 'evidence_excerpt']);
        });
    }
};