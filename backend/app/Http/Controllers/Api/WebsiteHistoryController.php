<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class WebsiteHistoryController extends Controller
{
    /**
     * Return all website generations belonging to an owned business.
     */
    public function index(Request $request, int $businessId)
    {
        // Verify that the authenticated user owns this business.
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        // Retrieve all versions, newest first, with their sections.
        $generations = $business->websiteGenerations()
            ->with('sections')
            ->orderByDesc('version')
            ->get();

        $history = $generations->map(function ($generation) {
            return [
                'id' => $generation->id,
                'version' => $generation->version,
                'status' => $generation->status,
                'created_at' => $generation->created_at,
                'completed_at' => $generation->completed_at,

                'preview_available' => (
                    $generation->status === 'completed'
                    && ! empty($generation->generated_html)
                ),

                'sections' => $generation->sections
                    ->map(function ($section) {
                        return [
                            'id' => $section->id,
                            'section_key' => $section->section_key,
                            'section_name' => $section->section_name,
                            'position' => $section->position,
                            'status' => $section->status,
                            'is_visible' => $section->is_visible,
                            'content_data' => $section->content_data,
                            'validation_data' => $section->validation_data,
                        ];
                    })
                    ->values(),
            ];
        })->values();

        return response()->json([
            'business_id' => $business->id,
            'total_versions' => $history->count(),
            'generations' => $history,
        ]);
    }
}
