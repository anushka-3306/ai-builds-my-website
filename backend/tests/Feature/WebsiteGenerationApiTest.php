<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Models\WebsiteGeneration;
use App\Models\WebsiteSection;
use App\Services\WebsiteGenerationService;
use App\Services\WebsiteHtmlRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class WebsiteGenerationApiTest extends TestCase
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
        string $status
    ): WebsiteGeneration {
        $generation = $business->websiteGenerations()->create([
            'version' => 1,
            'status' => $status,
            'generation_prompt' => 'Synthetic test prompt.',
            'design_config' => [
                'theme' => [
                    'primary_color' => '#244B3C',
                    'secondary_color' => '#D9C9A3',
                    'background_color' => '#FAF8F2',
                ],
            ],
            'generated_html' => $status === 'completed'
                ? '<html><body>Test website</body></html>'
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
            ],
            'status' => $status === 'completed'
                ? 'rendered'
                : 'needs_review',
            'is_visible' => true,
        ]);

        return $generation->load('sections');
    }

    public function test_owned_business_can_generate_and_render_website(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user);

        $result = [
            'validation' => [
                'status' => 'supported',
            ],
        ];

        $generation = $this->createGeneration(
            $business,
            'completed'
        );

        $service = Mockery::mock(WebsiteGenerationService::class);

        $service->shouldReceive('generateWebsite')
            ->once()
            ->with(Mockery::on(
                fn ($value) => $value->id === $business->id
            ))
            ->andReturn($result);

        $service->shouldReceive('saveGeneration')
            ->once()
            ->with(
                Mockery::on(
                    fn ($value) => $value->id === $business->id
                ),
                $result
            )
            ->andReturn($generation);

        $this->app->instance(
            WebsiteGenerationService::class,
            $service
        );

        $renderer = Mockery::mock(WebsiteHtmlRenderer::class);

        $renderer->shouldReceive('renderPreviewAndSave')
            ->once()
            ->with(Mockery::on(
                fn ($value) => $value->id === $generation->id
            ))
            ->andReturnUsing(function ($value) {
                $value->generated_html =
                    '<html><body>Test website</body></html>';

                return $value;
            });

        $this->app->instance(
            WebsiteHtmlRenderer::class,
            $renderer
        );

        $response = $this->actingAs($user)->postJson(
            "/api/businesses/{$business->id}/generate"
        );

        $response->assertCreated()
            ->assertJsonPath('generation.status', 'completed')
            ->assertJsonPath('generation.preview_available', true)
            ->assertJsonPath(
                'generation.sections.0.section_key',
                'hero'
            );
    }

    public function test_generation_requiring_review_can_be_previewed_without_approval(): void
    {
        $user = User::factory()->create();
        $business = $this->createBusiness($user);

        $result = [
            'validation' => [
                'status' => 'needs_review',
            ],
        ];

        $generation = $this->createGeneration(
            $business,
            'needs_review'
        );

        $service = Mockery::mock(WebsiteGenerationService::class);

        $service->shouldReceive('generateWebsite')
            ->once()
            ->andReturn($result);

        $service->shouldReceive('saveGeneration')
            ->once()
            ->andReturn($generation);

        $this->app->instance(
            WebsiteGenerationService::class,
            $service
        );

        $renderer = Mockery::mock(WebsiteHtmlRenderer::class);

        $renderer->shouldReceive('renderPreviewAndSave')
            ->once()
            ->with(Mockery::on(
                fn ($value) => $value->id === $generation->id
            ))
            ->andReturnUsing(function ($value) {
                $value->generated_html =
                    '<html><body>Preview requiring review</body></html>';

                return $value;
            });

        $renderer->shouldNotReceive('renderAndSave');

        $this->app->instance(
            WebsiteHtmlRenderer::class,
            $renderer
        );

        $response = $this->actingAs($user)->postJson(
            "/api/businesses/{$business->id}/generate"
        );

        $response->assertCreated()
            ->assertJsonPath('generation.status', 'needs_review')
            ->assertJsonPath('generation.preview_available', true)
            ->assertJsonPath(
                'generation.sections.0.status',
                'needs_review'
            );
    }

    public function test_user_cannot_generate_website_for_another_users_business(): void
    {
        $owner = User::factory()->create();
        $anotherUser = User::factory()->create();

        $business = $this->createBusiness($owner);

        $service = Mockery::mock(WebsiteGenerationService::class);

        $service->shouldNotReceive('generateWebsite');
        $service->shouldNotReceive('saveGeneration');

        $this->app->instance(
            WebsiteGenerationService::class,
            $service
        );

        $response = $this->actingAs($anotherUser)->postJson(
            "/api/businesses/{$business->id}/generate"
        );

        $response->assertNotFound();
    }
}
