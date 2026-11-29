<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WebsiteGeneration;
use Illuminate\Http\Request;

class WebsitePreviewController extends Controller
{
    /**
     * Return the rendered HTML for an owned website generation.
     */
    public function show(
        Request $request,
        int $businessId,
        int $generationId
    ) {
        // Verify that the authenticated user owns this business.
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        // Ensure the generation belongs to this business.
        $generation = $business->websiteGenerations()
            ->findOrFail($generationId);

        // Do not preview incomplete generations.
        if (
    !in_array($generation->status, ['completed', 'needs_review'], true) ||
    empty($generation->generated_html)
) {
            return response()->json([
                'message' => 'This website generation is not ready for preview.',
            ], 422);
        }

        return response($generation->generated_html, 200)
            ->header('Content-Type', 'text/html; charset=UTF-8')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}