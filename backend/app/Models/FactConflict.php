<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class FactConflict extends Model
{
    protected $fillable = [
        'business_id',
        'fact_key',
        'status',
        'resolved_fact_id',
        'resolution_note',
        'resolved_at',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(FactConflictItem::class);
    }

    public function extractedFacts(): BelongsToMany
    {
        return $this->belongsToMany(
            ExtractedFact::class,
            'fact_conflict_items'
        );
    }

    public function resolvedFact(): BelongsTo
    {
        return $this->belongsTo(ExtractedFact::class, 'resolved_fact_id');
    }
}