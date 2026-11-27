<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Business extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'city',
        'business_type',
        'description',
        'status',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sources(): HasMany
    {
        return $this->hasMany(BusinessSource::class);
    }
    public function extractedFacts(): HasMany
{
    return $this->hasMany(ExtractedFact::class);
}
public function websiteGenerations(): HasMany
{
    return $this->hasMany(WebsiteGeneration::class);
}
public function publishedWebsites(): HasMany
{
    return $this->hasMany(PublishedWebsite::class);
}
public function auditLogs(): HasMany
{
    return $this->hasMany(AuditLog::class);
}
}