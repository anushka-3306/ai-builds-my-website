<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FactConflictItem extends Model
{
    protected $fillable = [
        'fact_conflict_id',
        'extracted_fact_id',
    ];

    public function conflict(): BelongsTo
    {
        return $this->belongsTo(FactConflict::class, 'fact_conflict_id');
    }

    public function extractedFact(): BelongsTo
    {
        return $this->belongsTo(ExtractedFact::class);
    }
}