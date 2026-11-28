<?php

namespace App\Services;

use App\Models\AuditLog;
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

        $originalEditedContent = $sourceSection->content_data ?? [];
        $updatedEditedContent = array_replace(
            $originalEditedContent,
            $contentData
        );

        $hasSubstantiveChanges = $this->hasSubstantiveChanges(
            $originalEditedContent,
            $updatedEditedContent
        );

        $sections = $sourceGeneration->sections
            ->sortBy('position')
            ->values()
            ->map(function (WebsiteSection $section) use (
                $sourceSection,
                $updatedEditedContent,
                $hasSubstantiveChanges
            ) {
                $content = $section->content_data ?? [];

                $validation = $section->validation_data ?? [
                    'status' => 'needs_review',
                    'claims' => [],
                    'matched_facts' => [],
                ];

                $isOwnerEdited = (
                    (int) $section->id === (int) $sourceSection->id
                );

                if ($isOwnerEdited) {
                    $content = $updatedEditedContent;

                    if ($hasSubstantiveChanges) {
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
            $sourceSection,
            $sections,
            $allSectionsApproved,
            $originalEditedContent,
            $updatedEditedContent,
            $hasSubstantiveChanges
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

            // Locate the newly created copy of the edited section.
            $newEditedSection = $generation->sections
                ->firstWhere('section_key', $sourceSection->section_key);

            if (!$newEditedSection) {
                throw new RuntimeException(
                    'The edited section could not be found in the new version.'
                );
            }

            $validationData = $newEditedSection->validation_data ?? [];

            // Record the manual edit and its provenance.
            AuditLog::create([
                'user_id' => $business->user_id,
                'business_id' => $business->id,
                'action' => 'website_section_edited',
                'entity_type' => 'website_section',
                'entity_id' => $newEditedSection->id,
                'description' => (
                    'Business owner edited website section "'
                    . $sourceSection->section_name
                    . '" and created website version '
                    . $generation->version
                    . '.'
                ),
                'metadata' => [
                    'section_key' => $sourceSection->section_key,
                    'source_section_id' => $sourceSection->id,
                    'new_section_id' => $newEditedSection->id,
                    'source_generation_id' => $sourceGeneration->id,
                    'source_generation_version' => $sourceGeneration->version,
                    'new_generation_id' => $generation->id,
                    'new_generation_version' => $generation->version,
                    'original_content' => $originalEditedContent,
                    'updated_content' => $updatedEditedContent,
                    'substantive_change' => $hasSubstantiveChanges,
                    'validation_status' => $validationData['status'] ?? 'needs_review',
                    'validation_method' => (
                        $validationData['validation_method']
                        ?? 'preserved_existing_validation'
                    ),
                    'provenance' => $hasSubstantiveChanges
                        ? 'owner_confirmed'
                        : 'existing_validation_preserved',
                ],
                'ip_address' => request()->ip(),
            ]);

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
