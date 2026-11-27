<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtractedFact extends Model
{
    protected $fillable = [
        'business_id',
        'business_source_id',
        'fact_key',
        'fact_value',
        'confidence_score',
        'verification_status',
    ];

    protected $casts = [
        'confidence_score' => 'decimal:4',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(BusinessSource::class, 'business_source_id');
    }
}