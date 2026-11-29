<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\WebsiteGeneration;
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
            $result = $generationService->generateWebsite($business);

            $generation = $generationService->saveGeneration(
                $business,
                $result
            );
if ($generation->status === 'completed') {
    $generation = $renderer->renderAndSave($generation);
} elseif ($generation->status === 'needs_review') {
    $generation = $renderer->renderPreviewAndSave($generation);
}

            $generation->load('sections');

            return response()->json([
                'message' => $generation->status === 'completed'
                    ? 'Website generated successfully.'
                    : 'Website generated but requires factual review.',
                'generation' => $this->formatGeneration($generation),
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

    /**
     * Regenerate a website using the owner's natural-language instructions.
     * The original generation remains unchanged; a new version is created.
     */
    public function regenerate(
        Request $request,
        int $businessId,
        int $generationId,
        WebsiteGenerationService $generationService,
        WebsiteHtmlRenderer $renderer
    ) {
        $validated = $request->validate([
            'prompt' => ['required', 'string', 'min:1', 'max:2000'],
            'section_key' => ['nullable', 'string', 'max:80'],
        ]);

        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        // Resolve the generation through the owned business to prevent
        // regenerating another business's generation by guessing its ID.
        $currentGeneration = $business->websiteGenerations()
            ->with('sections')
            ->findOrFail($generationId);

        try {
            $result = $generationService->regenerateWebsite(
                $business,
                $currentGeneration,
                trim($validated['prompt']),
                $validated['section_key'] ?? null
            );

            $newGeneration = $generationService->saveGeneration(
                $business,
                $result
            );

            if ($newGeneration->status === 'completed') {
                $newGeneration = $renderer->renderAndSave($newGeneration);
            }

            $newGeneration->load('sections');

            return response()->json([
                'message' => $newGeneration->status === 'completed'
                    ? 'Website regenerated successfully.'
                    : 'Website regenerated but requires factual review.',
                'generation' => $this->formatGeneration($newGeneration),
            ], 201);
        } catch (Throwable $exception) {
            Log::error('Website regeneration failed.', [
                'business_id' => $business->id,
                'generation_id' => $currentGeneration->id,
                'user_id' => $request->user()->id,
                'exception' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'Website regeneration failed. Please try again.',
            ], 500);
        }
    }

    /**
     * Keep the generation response shape consistent across endpoints.
     */
    private function formatGeneration(WebsiteGeneration $generation): array
    {
        return [
            'id' => $generation->id,
            'version' => $generation->version,
            'status' => $generation->status,
            'design_config' => $generation->design_config,
            'preview_available' => in_array(
                    $generation->status,
                    ['completed', 'needs_review'],
                    true
                ) && !empty($generation->generated_html),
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
            )->values()->all(),
        ];
    }
}
