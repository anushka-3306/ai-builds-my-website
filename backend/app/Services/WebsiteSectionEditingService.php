<?php

namespace App\Services;

use App\Models\Business;
use App\Models\WebsiteGeneration;
use App\Models\WebsiteSection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WebsiteSectionEditingService
{
    public function __construct(
        private WebsiteGenerationService $generationService,
        private WebsiteHtmlRenderer $renderer
    ) {}

    /**
     * Create a new version from an existing version,
     * replacing only the selected section's content.
     *
     * Substantive manual edits are owner-confirmed.
     * Cosmetic edits preserve the existing validation status.
     */
    public function editSection(
        Business $business,
        WebsiteGeneration $sourceGeneration,
        WebsiteSection $sourceSection,
        array $contentData
    ): WebsiteGeneration {
        if (
            (int) $sourceGeneration->business_id !== (int) $business->id ||
            (int) $sourceSection->website_generation_id !== (int) $sourceGeneration->id
        ) {
            throw new RuntimeException(
                'The selected section does not belong to this website version.'
            );
        }

        $sourceGeneration->loadMissing('sections');

        $sections = $sourceGeneration->sections
            ->sortBy('position')
            ->values()
            ->map(function (WebsiteSection $section) use (
                $sourceSection,
                $contentData
            ) {
                $originalContent = $section->content_data ?? [];
                $content = $originalContent;

                $validation = $section->validation_data ?? [
                    'status' => 'needs_review',
                    'claims' => [],
                    'matched_facts' => [],
                ];

                $isOwnerEdited = (
                    (int) $section->id === (int) $sourceSection->id
                );

                if ($isOwnerEdited) {
                    $content = array_replace(
                        $originalContent,
                        $contentData
                    );

                    // Headline and CTA-only changes do not alter
                    // the substantive claims in the section.
                    $hasSubstantiveChanges = $this->hasSubstantiveChanges(
                        $originalContent,
                        $content
                    );

                    if ($hasSubstantiveChanges) {
                        // The business owner supplied this content.
                        // It is not independently source-verified.
                        $validation = [
                            'status' => 'owner_confirmed',
                            'validation_method' => 'business_owner_edit',
                            'claims' => [],
                            'matched_facts' => [],
                            'owner_confirmation' => [
                                'confirmed' => true,
                                'confirmed_at' => now()->toISOString(),
                            ],
                        ];
                    }
                }

                return [
                    'section_key' => $section->section_key,
                    'section_name' => $section->section_name,
                    'position' => $section->position,
                    'content' => $content,
                    'is_visible' => $section->is_visible,
                    'validation' => $validation,
                ];
            })
            ->all();

        // Supported and owner-confirmed sections are eligible
        // for rendering. Sections needing review are not.
        $allSectionsApproved = collect($sections)->every(
            fn (array $section) => in_array(
                $section['validation']['status'] ?? 'needs_review',
                ['supported', 'owner_confirmed'],
                true
            )
        );

        return DB::transaction(function () use (
            $business,
            $sourceGeneration,
            $sections,
            $allSectionsApproved
        ) {
            Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->firstOrFail();

            $nextVersion = (
                $business->websiteGenerations()->max('version') ?? 0
            ) + 1;

            $now = now();

            $generation = $business->websiteGenerations()->create([
                'version' => $nextVersion,
                'status' => $allSectionsApproved
                    ? 'completed'
                    : 'needs_review',
                'generation_prompt' => (
                    ($sourceGeneration->generation_prompt ?? '')
                    . "\n\nManual section edit copied from version "
                    . $sourceGeneration->version
                    . ". Content supplied by the authenticated business owner."
                ),
                'design_config' => $sourceGeneration->design_config,
                'generated_html' => null,
                'started_at' => $now,
                'completed_at' => $now,
            ]);

            foreach ($sections as $section) {
                $validationStatus = (
                    $section['validation']['status'] ?? 'needs_review'
                );

                $sectionStatus = in_array(
                    $validationStatus,
                    ['supported', 'owner_confirmed'],
                    true
                ) ? 'generated' : 'needs_review';

                $generation->sections()->create([
                    'section_key' => $section['section_key'],
                    'section_name' => $section['section_name'],
                    'position' => $section['position'],
                    'content_data' => $section['content'],
                    'validation_data' => $section['validation'],
                    'html_content' => null,
                    'status' => $sectionStatus,
                    'is_visible' => $section['is_visible'],
                ]);
            }

            $generation->load('sections');

            if ($generation->status === 'completed') {
                $generation = $this->renderer->renderAndSave(
                    $generation
                );
            }

            // Refresh the relationship from the current model instance.
            // Avoid fresh(), which is problematic with mocked models.
            return $generation;
        });
    }

    /**
     * Determine whether the edit changes substantive section content.
     * Cosmetic fields are excluded from the comparison.
     */
    private function hasSubstantiveChanges(
        array $originalContent,
        array $updatedContent
    ): bool {
        $cosmeticFields = [
            'headline',
            'cta_text',
            'button_text',
        ];

        foreach ($cosmeticFields as $field) {
            unset($originalContent[$field], $updatedContent[$field]);
        }

        return $originalContent !== $updatedContent;
    }
}
