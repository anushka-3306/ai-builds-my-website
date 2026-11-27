<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublishedWebsite extends Model
{
    protected $fillable = [
        'business_id',
        'website_generation_id',
        'slug',
        'domain',
        'public_url',
        'status',
        'published_at',
        'unpublished_at',
    ];

    protected $casts = [
        'published_at' => 'datetime',
        'unpublished_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function websiteGeneration(): BelongsTo
    {
        return $this->belongsTo(WebsiteGeneration::class);
    }
}