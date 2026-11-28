<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExtractedFact extends Model
{
    public const STATUS_PENDING = 'pending';

public const STATUS_VERIFIED = 'verified';

public const STATUS_REJECTED = 'rejected';
public const CLASSIFICATION_SOURCE_SUPPORTED = 'source_supported';

public const CLASSIFICATION_ILLUSTRATIVE = 'illustrative';

public const CLASSIFICATION_NEEDS_CONFIRMATION = 'needs_confirmation';

    protected $fillable = [
    'business_id',
    'business_source_id',
    'fact_key',
    'fact_value',
    'classification',
    'evidence_excerpt',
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