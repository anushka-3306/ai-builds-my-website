<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessSource extends Model
{
    protected $fillable = [
        'business_id',
        'source_type',
        'source_name',
        'source_url',
        'file_path',
        'mime_type',
        'processing_status',
        'extracted_text',
        'error_message',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
    public function extractedFacts(): HasMany
{
    return $this->hasMany(ExtractedFact::class);
}
}