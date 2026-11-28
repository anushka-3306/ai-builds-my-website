<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteSection extends Model
{
    protected $fillable = [
        'website_generation_id',
        'section_key',
        'section_name',
        'position',
        'html_content',
        'content_data',
        'validation_data',
        'status',
        'is_visible',
    ];

    protected $casts = [
        'content_data' => 'array',
        'validation_data' => 'array',
        'is_visible' => 'boolean',
    ];

    public function websiteGeneration(): BelongsTo
    {
        return $this->belongsTo(WebsiteGeneration::class);
    }
}
