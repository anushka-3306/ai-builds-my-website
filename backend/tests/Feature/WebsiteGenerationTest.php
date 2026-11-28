<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessSource;
use App\Models\ExtractedFact;
use App\Models\User;
use App\Services\GeminiService;
use App\Services\SemanticFactVerifier;
use App\Services\WebsiteGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class WebsiteGenerationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a business with verified source-supported facts.
     */
    private function createTestBusiness(
        array $additionalFacts = []
    ): Business {
        $user = User::factory()->create();

        $business = Business::create([
            'user_id' => $user->id,
            'name' => 'Lexora Legal',
            'city' => 'Mumbai',
            'business_type' => 'Law Firm',
            'description' => 'Synthetic test business.',
            'status' => 'draft',
        ]);

        $source = BusinessSource::create([
            'business_id' => $business->id,
            'source_type' => 'file',
            'source_name' => 'Synthetic Demo Facts',
            'processing_status' => 'completed',
            'extracted_text' => 'Synthetic test data only.',
        ]);

        $facts = array_merge([
            'business_name' => 'Lexora Legal',
            'business_category' => 'Law Firm',
            'business_city' => 'Mumbai, Maharashtra, India',
            'business_short_description' =>
                'A law firm providing legal services to individuals and businesses.',
            'practice_areas' =>
                'Corporate Law, Intellectual Property Law, Contract Law',
        ], $additionalFacts);

        foreach ($facts as $key => $value) {
            ExtractedFact::create([
                'business_id' => $business->id,
                'business_source_id' => $source->id,
                'fact_key' => $key,
                'fact_value' => $value,
                'classification' =>
                    ExtractedFact::CLASSIFICATION_SOURCE_SUPPORTED,
                'verification_status' =>
                    ExtractedFact::STATUS_VERIFIED,
                'evidence_excerpt' => $value,
                'confidence_score' => 1.0000,
            ]);
        }

        return $business;
    }

    /**
     * Build a reusable mock for website generation.
     */
    private function mockWebsiteGeneration(array $website): void
    {
        $gemini = Mockery::mock(GeminiService::class);

        $gemini->shouldReceive('generateText')
            ->once()
            ->andReturn(json_encode(
                $website,
                JSON_THROW_ON_ERROR
            ));

        $this->app->instance(
            GeminiService::class,
            $gemini
        );
    }

    /**
     * Build a semantic verifier mock that approves claims
     * using a supplied verified fact.
     */
    private function mockSemanticVerifierAsSupported(): void
    {
        $semanticVerifier = Mockery::mock(
            SemanticFactVerifier::class
        );

        $semanticVerifier->shouldReceive('verifyClaims')
            ->once()
            ->andReturnUsing(
                function (array $claims, array $trustedFacts) {
                    $fact = collect($trustedFacts)->first(
                        fn ($item) => !in_array(
                            $item['fact_key'] ?? '',
                            ['business_name', 'business_category'],
                            true
                        )
                    );

                    if (!$fact) {
                        return array_map(
                            fn () => [
                                'status' => 'uncertain',
                                'matched_facts' => [],
                                'unsupported_details' => [],
                                'reason' => 'No suitable verified fact was available.',
                            ],
                            $claims
                        );
                    }

                    return array_map(
                        fn ($claim) => [
                            'status' => 'supported',
                            'matched_facts' => [[
                                'fact_key' => $fact['fact_key'],
                                'fact_value' => $fact['fact_value'],
                                'source_name' => $fact['source_name'] ?? null,
                            ]],
                            'unsupported_details' => [],
                            'reason' => 'Supported by mocked verified evidence.',
                        ],
                        $claims
                    );
                }
            );

        $this->app->instance(
            SemanticFactVerifier::class,
            $semanticVerifier
        );
    }

    /**
     * Build a semantic verifier mock that rejects
     * unsupported experience claims.
     */
    private function mockSemanticVerifierWithUnsupportedClaim(): void
    {
        $semanticVerifier = Mockery::mock(
            SemanticFactVerifier::class
        );

        $semanticVerifier->shouldReceive('verifyClaims')
            ->once()
            ->andReturnUsing(
                function (array $claims, array $trustedFacts) {
                    $fact = collect($trustedFacts)->first(
                        fn ($item) => !in_array(
                            $item['fact_key'] ?? '',
                            ['business_name', 'business_category'],
                            true
                        )
                    );

                    return array_map(
                        function ($claim) use ($fact) {
                            $unsupported = str_contains(
                                mb_strtolower($claim),
                                '25 years of experience'
                            );

                            return [
                                'status' => $unsupported
                                    ? 'unsupported'
                                    : 'supported',

                                'matched_facts' => (
                                    !$unsupported && $fact
                                ) ? [[
                                    'fact_key' => $fact['fact_key'],
                                    'fact_value' => $fact['fact_value'],
                                    'source_name' => $fact['source_name'] ?? null,
                                ]] : [],

                                'unsupported_details' => $unsupported
                                    ? ['25 years of experience']
                                    : [],

                                'reason' => $unsupported
                                    ? 'No verified evidence supports this experience claim.'
                                    : 'Supported by mocked verified evidence.',
                            ];
                        },
                        $claims
                    );
                }
            );

        $this->app->instance(
            SemanticFactVerifier::class,
            $semanticVerifier
        );
    }

    /**
     * Test that a website with supported claims passes
     * website-wide factual validation.
     */
    public function test_website_generation_validates_all_sections_together(): void
    {
        $business = $this->createTestBusiness();

        $generatedWebsite = [
            'website' => [
                'theme' => [
                    'primary_color' => '#244B3C',
                    'secondary_color' => '#D9C9A3',
                    'background_color' => '#FAF8F2',
                ],
            ],

            'sections' => [
                [
                    'section_key' => 'hero',
                    'section_name' => 'Home',
                    'position' => 1,
                    'content' => [
                        'headline' => 'Lexora Legal',
                        'subheadline' =>
                            'A law firm providing legal services to individuals and businesses.',
                    ],
                ],
                [
                    'section_key' => 'about',
                    'section_name' => 'About',
                    'position' => 2,
                    'content' => [
                        'heading' => 'About Lexora Legal',
                        'description' =>
                            'Lexora Legal is a law firm based in Mumbai, Maharashtra, India.',
                    ],
                ],
                [
                    'section_key' => 'practice_areas',
                    'section_name' => 'Practice Areas',
                    'position' => 3,
                    'content' => [
                        'heading' => 'Practice Areas',
                        'items' => [
                            [
                                'title' => 'Corporate Law',
                                'description' => 'Corporate Law.',
                            ],
                            [
                                'title' => 'Intellectual Property Law',
                                'description' => 'Intellectual Property Law.',
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->mockWebsiteGeneration($generatedWebsite);

        $this->mockSemanticVerifierAsSupported();

        $service = app(WebsiteGenerationService::class);

        $result = $service->generateWebsite($business);

        $this->assertSame(
            'supported',
            $result['validation']['status']
        );

        $this->assertCount(
            3,
            $result['validation']['sections']
        );

        foreach ($result['validation']['sections'] as $section) {
            $this->assertSame(
                'supported',
                $section['status'],
                "Section {$section['section_key']} was not supported."
            );
        }
    }

    /**
     * Test that an unsupported experience claim causes
     * the website to remain under review.
     */
    public function test_unsupported_claim_keeps_website_under_review(): void
    {
        $business = $this->createTestBusiness();

        $generatedWebsite = [
            'website' => [
                'theme' => [
                    'primary_color' => '#244B3C',
                    'secondary_color' => '#D9C9A3',
                    'background_color' => '#FAF8F2',
                ],
            ],

            'sections' => [
                [
                    'section_key' => 'hero',
                    'section_name' => 'Home',
                    'position' => 1,
                    'content' => [
                        'headline' => 'Lexora Legal',
                        'subheadline' =>
                            'A law firm providing legal services to individuals and businesses.',
                    ],
                ],
                [
                    'section_key' => 'about',
                    'section_name' => 'About',
                    'position' => 2,
                    'content' => [
                        'heading' => 'About Lexora Legal',
                        'description' =>
                            'Lexora Legal has 25 years of experience.',
                    ],
                ],
            ],
        ];

        $this->mockWebsiteGeneration($generatedWebsite);

        $this->mockSemanticVerifierWithUnsupportedClaim();

        $service = app(WebsiteGenerationService::class);

        $result = $service->generateWebsite($business);

        $this->assertSame(
            'needs_review',
            $result['validation']['status']
        );

        $aboutSection = collect(
            $result['validation']['sections']
        )->firstWhere('section_key', 'about');

        $this->assertNotNull($aboutSection);

        $this->assertSame(
            'needs_review',
            $aboutSection['status']
        );

        $unsupportedClaim = collect($aboutSection['claims'])
            ->first(
                fn ($claim) => str_contains(
                    $claim['claim'],
                    '25 years of experience'
                )
            );

        $this->assertNotNull($unsupportedClaim);

        $this->assertSame(
            'needs_review',
            $unsupportedClaim['status']
        );
    }
}
