<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PublishedWebsite;
use Illuminate\Http\Response;

class PublicWebsiteController extends Controller
{
    /**
     * Serve the latest published HTML at /sites/{slug}.
     */
    public function show(string $slug): Response
    {
        $website = PublishedWebsite::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with('websiteGeneration')
            ->firstOrFail();

        $html = $website->websiteGeneration?->generated_html;

        abort_if(!is_string($html) || trim($html) === '', 404);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Cache-Control' => 'public, max-age=60',
        ]);
    }
}
