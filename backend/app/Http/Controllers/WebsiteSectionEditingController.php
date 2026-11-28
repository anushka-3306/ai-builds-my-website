<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\WebsiteGeneration;
use App\Models\WebsiteSection;
use App\Services\WebsiteSectionEditingService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WebsiteSectionEditingController extends Controller
{
    public function update(
        Request $request,
        int $businessId,
        int $generationId,
        int $sectionId,
        WebsiteSectionEditingService $editingService
    ) {
        $business = $request->user()
            ->businesses()
            ->findOrFail($businessId);

        $generation = $business->websiteGenerations()
            ->findOrFail($generationId);

        $section = $generation->sections()
            ->findOrFail($sectionId);

        $validated = $request->validate([
            'content_data' => [
                'required',
                'array:headline,description,cta_text,items',
            ],

            'content_data.headline' => [
                'sometimes',
                'nullable',
                'string',
                'max:180',
            ],

            'content_data.description' => [
                'sometimes',
                'nullable',
                'string',
                'max:2000',
            ],

            'content_data.cta_text' => [
                'sometimes',
                'nullable',
                'string',
                'max:100',
            ],

            'content_data.items' => [
                'sometimes',
                'array',
                'max:20',
            ],

            'content_data.items.*' => [
                'array:title,name,description',
            ],

            'content_data.items.*.title' => [
                'sometimes',
                'nullable',
                'string',
                'max:180',
            ],

            'content_data.items.*.name' => [
                'sometimes',
                'nullable',
                'string',
                'max:180',
            ],

            'content_data.items.*.description' => [
                'sometimes',
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        if (empty($validated['content_data'])) {
            throw ValidationException::withMessages([
                'content_data' => 'Provide at least one section field to update.',
            ]);
        }

        $updatedGeneration = $editingService->editSection(
            $business,
            $generation,
            $section,
            $validated['content_data']
        );

        return response()->json([
            'message' => $updatedGeneration->status === 'completed'
                ? 'Section edited and website validated successfully.'
                : 'Section edited. The new website version requires factual review.',

            'generation' => [
                'id' => $updatedGeneration->id,
                'version' => $updatedGeneration->version,
                'status' => $updatedGeneration->status,
                'design_config' => $updatedGeneration->design_config,
                'preview_available' => (
                    $updatedGeneration->status === 'completed' &&
                    !empty($updatedGeneration->generated_html)
                ),
                'sections' => $updatedGeneration->sections
                    ->map(fn (WebsiteSection $item) => [
                        'id' => $item->id,
                        'key' => $item->section_key,
                        'name' => $item->section_name,
                        'position' => $item->position,
                        'content_data' => $item->content_data,
                        'status' => $item->status,
                        'is_visible' => $item->is_visible,
                        'validation_data' => $item->validation_data,
                    ])
                    ->values(),
            ],
        ]);
    }
}
