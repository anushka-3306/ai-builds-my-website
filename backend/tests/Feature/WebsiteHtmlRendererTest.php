<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use App\Models\WebsiteGeneration;
use App\Models\WebsiteSection;
use App\Services\WebsiteHtmlRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class WebsiteHtmlRendererTest extends TestCase
{
    use RefreshDatabase;

    private function createGeneration(
        string $generationStatus,
        string $sectionStatus
    ): WebsiteGeneration {
        $user = User::factory()->create();

        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Lexora Legal',
            'city' => 'Mumbai',
            'business_type' => 'Law Firm',
            'description' => 'Synthetic test business.',
            'status' => 'draft',
        ]);

        $generation = WebsiteGeneration::create([
            'business_id' => $business->id,
            'version' => 1,
            'status' => $generationStatus,
            'design_config' => [
                'theme' => [
                    'primary_color' => '#244B3C',
                    'secondary_color' => '#D9C9A3',
                    'background_color' => '#FAF8F2',
                ],
            ],
        ]);

        WebsiteSection::create([
            'website_generation_id' => $generation->id,
            'section_key' => 'hero',
            'section_name' => 'Home',
            'position' => 1,
            'content_data' => [
                'headline' => 'Lexora Legal',
                'subheadline' => 'Synthetic test content.',
            ],
            'status' => $sectionStatus,
            'is_visible' => true,
        ]);

        return $generation;
    }

    /**
     * An unapproved generation must never be rendered.
     */
    public function test_generation_requiring_review_cannot_be_rendered(): void
    {
        $generation = $this->createGeneration(
            'needs_review',
            'needs_review'
        );

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'Cannot render a website that has not passed factual validation.'
        );

        app(WebsiteHtmlRenderer::class)
            ->renderAndSave($generation);
    }

    /**
     * A completed generation with an unapproved section
     * must also be rejected.
     */
    public function test_generation_with_unapproved_section_cannot_be_rendered(): void
    {
        $generation = $this->createGeneration(
            'completed',
            'needs_review'
        );

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessage(
            'Cannot render a website containing sections that require factual review.'
        );

        app(WebsiteHtmlRenderer::class)
            ->renderAndSave($generation);
    }

public function test_approved_generation_can_be_rendered_and_saved(): void
{
    $generation = $this->createGeneration(
        'completed',
        'generated'
    );

    $renderedGeneration = app(WebsiteHtmlRenderer::class)
        ->renderAndSave($generation);

    $this->assertNotEmpty($renderedGeneration->generated_html);

    $this->assertStringContainsString(
        'Lexora Legal',
        $renderedGeneration->generated_html
    );

    $this->assertSame(
        'rendered',
        $renderedGeneration->sections->first()->status
    );
}

}
