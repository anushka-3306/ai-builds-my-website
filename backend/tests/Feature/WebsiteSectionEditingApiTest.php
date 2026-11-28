<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use App\Models\WebsiteGeneration;
use App\Models\WebsiteSection;
use App\Services\WebsiteGenerationService;
use App\Services\WebsiteHtmlRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class WebsiteSectionEditingApiTest extends TestCase
{
    use RefreshDatabase;

    private function createBusiness(User $user): Business
    {
        return Business::create([
            'user_id' => $user->id,
            'name' => 'Test Business',
            'city' => 'Mumbai',
            'business_type' => 'Cafe',
            'description' => 'Synthetic test business.',
            'status' => 'draft',
        ]);
    }

    private function createGeneration(
        Business $business,
        int $version,
        string $status = 'completed'
    ): WebsiteGeneration {
        $generation = $business->websiteGenerations()->create([
            'version' => $version,
            'status' => $status,
            'generation_prompt' => 'Synthetic test prompt.',
            'design_config' => [
                'title' => 'Test Business',
                'theme' => [
                    'primary_color' => '#244B3C',
                    'secondary_color' => '#D9C9A3',
                    'background_color' => '#FAF8F2',
                ],
            ],
            'generated_html' => $status === 'completed'
                ? '<html><body>Original website</body></html>'
                : null,
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        WebsiteSection::create([
            'website_generation_id' => $generation->id,
            'section_key' => 'hero',
            'section_name' => 'Home',
            'position' => 1,
            'content_data' => [
                'headline' => 'Test Business',
                'description' => 'Original description.',
            ],
            'validation_data' => [
                'status' => 'supported',
                'claims' => [],
                'matched_facts' => [],
            ],
            'html_content' => null,
            'status' => $status === 'completed'
                ? 'rendered'
                : 'needs_review',
            'is_visible' => true,
        ]);

        return $generation->load('sections');
    }

private function mockValidation(string $status): void
{
    $service = Mockery::mock(WebsiteGenerationService::class);

    // Manual owner edits no longer use source-based revalidation.
    $service->shouldNotReceive('validateEditedSections');

    $this->app->instance(WebsiteGenerationService::class, $service);
}

    private function mockRenderer(bool $shouldRender): void
    {
        $renderer = Mockery::mock(WebsiteHtmlRenderer::class);

        if ($shouldRender) {
            $renderer->shouldReceive('renderAndSave')
                ->once()
                ->andReturnUsing(function (WebsiteGeneration $generation) {
                    $generation->update([
                        'generated_html' => '<html><body>Updated website</body></html>',
                    ]);

                    $generation->sections()->update([
                        'status' => 'rendered',
                    ]);

                    return $generation->fresh()->load('sections');
                });
        } else {
            $renderer->shouldNotReceive('renderAndSave');
        }

        $this->app->instance(WebsiteHtmlRenderer::class, $renderer);
    }

    public function test_editing_section_creates_new_version_and_preserves_original(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user);

        $original = $this->createGeneration($business, 1);

        $this->mockValidation('supported');
        $this->mockRenderer(true);

        $response = $this->actingAs($user)->patchJson(
            "/api/businesses/{$business->id}/generations/{$original->id}/sections/{$original->sections[0]->id}",
            [
                'content_data' => [
                    'description' => 'Updated verified description.',
                ],
            ]
        );

        $response->assertOk()
            ->assertJsonPath('generation.version', 2)
            ->assertJsonPath('generation.status', 'completed')
            ->assertJsonPath('generation.preview_available', true);

        $this->assertDatabaseHas('website_generations', [
            'id' => $original->id,
            'version' => 1,
            'status' => 'completed',
            'generated_html' => '<html><body>Original website</body></html>',
        ]);

        $newGenerationId = $response->json('generation.id');

        $this->assertDatabaseHas('website_generations', [
            'id' => $newGenerationId,
            'version' => 2,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('website_sections', [
            'website_generation_id' => $newGenerationId,
            'section_key' => 'hero',
            'status' => 'rendered',
        ]);

        $this->assertDatabaseHas('website_sections', [
            'website_generation_id' => $original->id,
            'section_key' => 'hero',
            'status' => 'rendered',
        ]);

        $this->assertSame(
            'Original description.',
            $original->fresh()->sections()->first()->content_data['description']
        );

        $this->assertSame(
            'Updated verified description.',
            WebsiteGeneration::findOrFail($newGenerationId)
                ->sections()
                ->first()
                ->content_data['description']
        );
    }

    public function test_editing_older_version_uses_next_available_version_number(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user);

        $oldGeneration = $this->createGeneration($business, 1);
        $this->createGeneration($business, 2);
        $this->createGeneration($business, 3);

        $this->mockValidation('supported');
        $this->mockRenderer(true);

        $response = $this->actingAs($user)->patchJson(
            "/api/businesses/{$business->id}/generations/{$oldGeneration->id}/sections/{$oldGeneration->sections[0]->id}",
            [
                'content_data' => [
                    'description' => 'Edited from version one.',
                ],
            ]
        );

        $response->assertOk()
            ->assertJsonPath('generation.version', 4);

        $this->assertDatabaseHas('website_generations', [
            'business_id' => $business->id,
            'version' => 4,
        ]);

        $this->assertDatabaseHas('website_generations', [
            'id' => $oldGeneration->id,
            'version' => 1,
        ]);
    }


public function test_owner_edit_is_confirmed_and_rendered_without_source_verification(): void
{
    $user = User::factory()->create();
    $business = $this->createBusiness($user);

    $original = $this->createGeneration($business, 1);

    // Owner edits do not use source-based validation.
    $this->mockValidation('needs_review');
    $this->mockRenderer(true);

    $response = $this->actingAs($user)->patchJson(
        "/api/businesses/{$business->id}/generations/{$original->id}/sections/{$original->sections[0]->id}",
        [
            'content_data' => [
                'description' => 'We have won several awards.',
            ],
        ]
    );

    $response->assertOk()
        ->assertJsonPath('generation.version', 2)
        ->assertJsonPath('generation.status', 'completed')
        ->assertJsonPath('generation.preview_available', true);

    $newGeneration = WebsiteGeneration::findOrFail(
        $response->json('generation.id')
    );

    $section = $newGeneration->sections()->first();

    $this->assertSame('rendered', $section->status);
    $this->assertSame(
        'owner_confirmed',
        $section->validation_data['status']
    );
    $this->assertSame(
        'business_owner_edit',
        $section->validation_data['validation_method']
    );

    $this->assertSame(
        'We have won several awards.',
        $section->content_data['description']
    );

    // Original version remains unchanged.
    $this->assertSame(
        'Original description.',
        $original->sections()->first()->content_data['description']
    );

    // Verify the audit trail for the owner edit.
    $this->assertDatabaseHas('audit_logs', [
        'user_id' => $user->id,
        'business_id' => $business->id,
        'action' => 'website_section_edited',
        'entity_type' => 'website_section',
        'entity_id' => $section->id,
    ]);

    $auditLog = AuditLog::where('entity_id', $section->id)
        ->where('action', 'website_section_edited')
        ->firstOrFail();

    $this->assertSame(
        'owner_confirmed',
        $auditLog->metadata['provenance']
    );

    $this->assertSame(
        'business_owner_edit',
        $auditLog->metadata['validation_method']
    );

    $this->assertSame(1, $auditLog->metadata['source_generation_version']);
    $this->assertSame(2, $auditLog->metadata['new_generation_version']);

    $this->assertSame(
        'Original description.',
        $auditLog->metadata['original_content']['description']
    );

    $this->assertSame(
        'We have won several awards.',
        $auditLog->metadata['updated_content']['description']
    );
}


    public function test_user_cannot_edit_another_users_business(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

        $business = $this->createBusiness($owner);
        $generation = $this->createGeneration($business, 1);

        $service = Mockery::mock(WebsiteGenerationService::class);
        $service->shouldNotReceive('validateEditedSections');

        $this->app->instance(WebsiteGenerationService::class, $service);

        $renderer = Mockery::mock(WebsiteHtmlRenderer::class);
        $renderer->shouldNotReceive('renderAndSave');

        $this->app->instance(WebsiteHtmlRenderer::class, $renderer);

        $response = $this->actingAs($anotherUser)->patchJson(
            "/api/businesses/{$business->id}/generations/{$generation->id}/sections/{$generation->sections[0]->id}",
            [
                'content_data' => [
                    'description' => 'Unauthorized edit.',
                ],
            ]
        );

        $response->assertNotFound();
    }

    public function test_section_from_another_generation_cannot_be_edited(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user);

        $firstGeneration = $this->createGeneration($business, 1);
        $secondGeneration = $this->createGeneration($business, 2);

        $service = Mockery::mock(WebsiteGenerationService::class);
        $service->shouldNotReceive('validateEditedSections');

        $this->app->instance(WebsiteGenerationService::class, $service);

        $renderer = Mockery::mock(WebsiteHtmlRenderer::class);
        $renderer->shouldNotReceive('renderAndSave');

        $this->app->instance(WebsiteHtmlRenderer::class, $renderer);

        $response = $this->actingAs($user)->patchJson(
            "/api/businesses/{$business->id}/generations/{$firstGeneration->id}/sections/{$secondGeneration->sections[0]->id}",
            [
                'content_data' => [
                    'description' => 'Invalid cross-generation edit.',
                ],
            ]
        );

        $response->assertNotFound();
    }

public function test_editing_only_a_headline_preserves_all_approved_sections(): void
{
    $user = User::factory()->create();
    $business = $this->createBusiness($user);

    $original = $this->createGeneration($business, 4);

    $additionalSections = [
        ['key' => 'about', 'name' => 'Our Cafe', 'position' => 2],
        ['key' => 'offerings', 'name' => 'Our Offerings', 'position' => 3],
        ['key' => 'location', 'name' => 'Find Us', 'position' => 4],
    ];

    foreach ($additionalSections as $item) {
        WebsiteSection::create([
            'website_generation_id' => $original->id,
            'section_key' => $item['key'],
            'section_name' => $item['name'],
            'position' => $item['position'],
            'content_data' => [
                'headline' => $item['name'],
                'description' => 'Previously approved description.',
            ],
            'validation_data' => [
                'status' => 'supported',
                'claims' => [
                    [
                        'claim' => 'Previously approved description.',
                        'status' => 'supported',
                        'reason' => 'Matched verified facts.',
                        'matched_facts' => [],
                    ],
                ],
                'matched_facts' => [],
            ],
            'html_content' => '<section>Original content</section>',
            'status' => 'rendered',
            'is_visible' => true,
        ]);
    }

    // A headline-only edit must not trigger factual revalidation.
    $service = Mockery::mock(WebsiteGenerationService::class);
    $service->shouldNotReceive('validateEditedSections');

    $this->app->instance(WebsiteGenerationService::class, $service);

    $this->mockRenderer(true);

    $offerings = $original->sections()
        ->where('section_key', 'offerings')
        ->first();

    $response = $this->actingAs($user)->patchJson(
        "/api/businesses/{$business->id}/generations/{$original->id}/sections/{$offerings->id}",
        [
            'content_data' => [
                'headline' => 'Take a look at what we offer',
            ],
        ]
    );

    $response->assertOk()
        ->assertJsonPath('generation.version', 5)
        ->assertJsonPath('generation.status', 'completed')
        ->assertJsonPath('generation.preview_available', true);

    $newGenerationId = $response->json('generation.id');

    // All four sections should retain their approved status.
    $newSections = WebsiteGeneration::findOrFail($newGenerationId)
        ->sections()
        ->get();

    $this->assertCount(4, $newSections);

    foreach ($newSections as $section) {
        $this->assertSame('rendered', $section->status);
        $this->assertSame(
            'supported',
            $section->validation_data['status']
        );
    }

    // The edited headline must be saved.
    $this->assertSame(
        'Take a look at what we offer',
        $newSections->firstWhere('section_key', 'offerings')
            ->content_data['headline']
    );

    // Original version remains unchanged.
    $this->assertSame(
        'Our Offerings',
        $original->sections()
            ->where('section_key', 'offerings')
            ->first()
            ->content_data['headline']
    );

    $this->assertDatabaseHas('website_generations', [
        'id' => $original->id,
        'version' => 4,
        'status' => 'completed',
    ]);
}

public function test_owner_factual_edit_is_owner_confirmed_and_preserves_other_sections(): void
{
    $user = User::factory()->create();
    $business = $this->createBusiness($user);

    $original = $this->createGeneration($business, 4);

    foreach ([
        ['key' => 'about', 'name' => 'Our Cafe', 'position' => 2],
        ['key' => 'offerings', 'name' => 'Our Offerings', 'position' => 3],
        ['key' => 'location', 'name' => 'Find Us', 'position' => 4],
    ] as $item) {
        WebsiteSection::create([
            'website_generation_id' => $original->id,
            'section_key' => $item['key'],
            'section_name' => $item['name'],
            'position' => $item['position'],
            'content_data' => [
                'headline' => $item['name'],
                'description' => 'Previously approved description.',
            ],
            'validation_data' => [
                'status' => 'supported',
                'claims' => [
                    [
                        'claim' => 'Previously approved description.',
                        'status' => 'supported',
                        'reason' => 'Matched verified facts.',
                        'matched_facts' => [],
                    ],
                ],
                'matched_facts' => [],
            ],
            'html_content' => '<section>Original content</section>',
            'status' => 'rendered',
            'is_visible' => true,
        ]);
    }

    $this->mockValidation('needs_review');
    $this->mockRenderer(true);

    $offerings = $original->sections()
        ->where('section_key', 'offerings')
        ->firstOrFail();

    $response = $this->actingAs($user)->patchJson(
        "/api/businesses/{$business->id}/generations/{$original->id}/sections/{$offerings->id}",
        [
            'content_data' => [
                'description' => 'We have won several national awards.',
            ],
        ]
    );

    $response->assertOk()
        ->assertJsonPath('generation.version', 5)
        ->assertJsonPath('generation.status', 'completed')
        ->assertJsonPath('generation.preview_available', true);

    $newGeneration = WebsiteGeneration::findOrFail(
        $response->json('generation.id')
    );

    $sections = $newGeneration->sections()->get();

    $this->assertCount(4, $sections);

    foreach ($sections as $section) {
        $this->assertSame('rendered', $section->status);

        if ($section->section_key === 'offerings') {
            $this->assertSame(
                'owner_confirmed',
                $section->validation_data['status']
            );

            $this->assertSame(
                'business_owner_edit',
                $section->validation_data['validation_method']
            );

            $this->assertSame(
                'We have won several national awards.',
                $section->content_data['description']
            );
        } else {
            $this->assertSame(
                'supported',
                $section->validation_data['status']
            );
        }
    }

    // The original version remains unchanged.
    $this->assertSame(
        'Previously approved description.',
        $original->sections()
            ->where('section_key', 'offerings')
            ->first()
            ->content_data['description']
    );
}


    public function test_failed_rendering_rolls_back_generation_and_audit_log(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user);

        $original = $this->createGeneration($business, 1);

        $this->mockValidation('supported');

        $renderer = Mockery::mock(WebsiteHtmlRenderer::class);
        $renderer->shouldReceive('renderAndSave')
            ->once()
            ->andThrow(new RuntimeException('Simulated rendering failure.'));

        $this->app->instance(WebsiteHtmlRenderer::class, $renderer);

        $this->withoutExceptionHandling();

        try {
            $this->actingAs($user)->patchJson(
                "/api/businesses/{$business->id}/generations/{$original->id}/sections/{$original->sections[0]->id}",
                [
                    'content_data' => [
                        'description' => 'Updated description.',
                    ],
                ]
            );

            $this->fail('Expected rendering to fail.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated rendering failure.',
                $exception->getMessage()
            );
        }

        // The original generation must remain intact.
        $this->assertDatabaseCount('website_generations', 1);

        $this->assertDatabaseHas('website_generations', [
            'id' => $original->id,
            'version' => 1,
            'status' => 'completed',
        ]);

        // No audit entry should survive a failed transaction.
        $this->assertDatabaseMissing('audit_logs', [
            'business_id' => $business->id,
            'action' => 'website_section_edited',
        ]);

        // The original section content must remain unchanged.
        $this->assertSame(
            'Original description.',
            $original->fresh()->sections()->first()->content_data['description']
        );
    }

}
