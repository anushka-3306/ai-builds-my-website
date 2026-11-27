<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WebsiteGeneration extends Model
{
    protected $fillable = [
        'business_id',
        'version',
        'status',
        'generation_prompt',
        'design_config',
        'generated_html',
        'error_message',
        'started_at',
        'completed_at',
    ];

    protected $casts = [
        'design_config' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
    public function sections(): HasMany
{
    return $this->hasMany(WebsiteSection::class);
}
}