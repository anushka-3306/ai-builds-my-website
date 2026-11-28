<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Services\WebsiteGenerationService;
use App\Services\WebsiteHtmlRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class WebsiteGenerationController extends Controller
{
    /**
     * Generate and save a website for an owned business.
     */
    public function store(
        Request $request,
        int $businessId,
        WebsiteGenerationService $generationService,
        WebsiteHtmlRenderer $renderer
    ) {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        try {
            // Generate structured content and validate its claims.
            $result = $generationService->generateWebsite($business);

            // Save the generation and its individual sections.
            $generation = $generationService->saveGeneration(
                $business,
                $result
            );

            // Render only when every section passes validation.
            if ($generation->status === 'completed') {
                $generation = $renderer->renderAndSave($generation);
            }

            $generation->load('sections');

            return response()->json([
                'message' => $generation->status === 'completed'
                    ? 'Website generated successfully.'
                    : 'Website generated but requires factual review.',

                'generation' => [
                    'id' => $generation->id,
                    'version' => $generation->version,
                    'status' => $generation->status,
                    'design_config' => $generation->design_config,
                    'preview_available' => (
                        $generation->status === 'completed' &&
                        ! empty($generation->generated_html)
                    ),
                    'sections' => $generation->sections->map(
                        function ($section) {
                            return [
                                'id' => $section->id,
                                'section_key' => $section->section_key,
                                'section_name' => $section->section_name,
                                'position' => $section->position,
                                'content_data' => $section->content_data,
                                'validation_data' => $section->validation_data,
                                'status' => $section->status,
                                'is_visible' => $section->is_visible,
                            ];
                        }
                    )->values(),
                ],
            ], 201);

        } catch (Throwable $exception) {
            Log::error('Website generation failed.', [
                'business_id' => $business->id,
                'user_id' => $request->user()->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Website generation failed. Please try again.',
            ], 500);
        }
    }
}
