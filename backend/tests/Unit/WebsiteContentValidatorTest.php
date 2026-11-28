<?php

namespace Tests\Unit;

use App\Services\GeminiService;
use App\Services\SemanticFactVerifier;
use App\Services\WebsiteContentValidator;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteContentValidatorTest extends TestCase
{
    public function test_multiple_texts_use_one_semantic_verification_request(): void
    {
        $facts = [
            [
                'fact_key' => 'business_name',
                'fact_value' => 'Lexora Legal',
                'source_name' => 'Synthetic Demo Facts',
            ],
            [
                'fact_key' => 'business_category',
                'fact_value' => 'Law Firm',
                'source_name' => 'Synthetic Demo Facts',
            ],
            [
                'fact_key' => 'business_city',
                'fact_value' => 'Mumbai, Maharashtra, India',
                'source_name' => 'Synthetic Demo Facts',
            ],
            [
                'fact_key' => 'practice_areas',
                'fact_value' => 'Corporate Law, Intellectual Property Law, Contract Law',
                'source_name' => 'Synthetic Demo Facts',
            ],
            [
                'fact_key' => 'business_short_description',
                'fact_value' => 'A law firm providing legal services to individuals and businesses.',
                'source_name' => 'Synthetic Demo Facts',
            ],
        ];

        $texts = [
            'Lexora Legal is a law firm based in Mumbai, Maharashtra, India.',
            'Corporate Law and Intellectual Property Law.',
            'Lexora Legal has 25 years of experience.',
        ];

        $geminiResponse = [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'results' => [
                                        [
                                            'claim' => $texts[0],
                                            'status' => 'supported',
                                            'matched_facts' => [
                                                [
                                                    'fact_key' => 'business_city',
                                                    'fact_value' => 'Mumbai, Maharashtra, India',
                                                ],
                                            ],
                                            'unsupported_details' => [],
                                            'reason' => 'The location is supported by verified facts.',
                                        ],
                                        [
                                            'claim' => $texts[2],
                                            'status' => 'unsupported',
                                            'matched_facts' => [],
                                            'unsupported_details' => [
                                                '25 years of experience',
                                            ],
                                            'reason' => 'No evidence supports the experience claim.',
                                        ],
                                    ],
                                ]),
                            ],
                        ],
                    ],
                ],
            ],
        ];

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response(
                $geminiResponse,
                200
            ),
        ]);

        $validator = app(WebsiteContentValidator::class);

        $results = $validator->validateTexts($texts, $facts);

        // One result must be returned for each input text.
        $this->assertCount(3, $results);

        // The first text should be semantically supported.
        $this->assertSame('supported', $results[0]['status']);

        // The second text should be supported by exact matching.
        $this->assertSame('supported', $results[1]['status']);

        // The third text must remain under review.
        $this->assertSame('needs_review', $results[2]['status']);

        // The unsupported experience claim must not be approved.
        $this->assertSame(
            'needs_review',
            $results[2]['claims'][0]['status']
        );

        // Exactly one Gemini HTTP request should have been made.
        Http::assertSentCount(1);

        // The single request must contain the unresolved claims.
        Http::assertSent(function ($request) use ($texts) {
            $body = $request->data();

            $prompt = $body['contents'][0]['parts'][0]['text'] ?? '';

            return str_contains($prompt, $texts[0])
                && str_contains($prompt, $texts[2]);
        });
    }
    public function test_non_factual_promotional_language_does_not_require_verified_facts(): void
{
    $facts = [
        [
            'fact_key' => 'business_name',
            'fact_value' => 'Bloom & Brew',
            'source_name' => 'Demo PDF',
        ],
        [
            'fact_key' => 'business_city',
            'fact_value' => 'Mumbai, Maharashtra, India',
            'source_name' => 'Demo PDF',
        ],
    ];

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode([
                                    'results' => [
                                        [
                                            'claim' => 'Visit Bloom & Brew.',
                                            'status' => 'non_factual',
                                            'matched_facts' => [],
                                            'unsupported_details' => [],
                                            'reason' => 'Purely navigational call to action.',
                                        ],
                                        [
                                            'claim' => 'Visit our cafe at 123 MG Road.',
                                            'status' => 'unsupported',
                                            'matched_facts' => [],
                                            'unsupported_details' => [
                                                '123 MG Road',
                                            ],
                                            'reason' => 'The address is not verified.',
                                        ],
                                    ],
                                ]),
                            ],
                        ],
                    ],
                ],
            ],
        ], 200),
    ]);

    $validator = app(WebsiteContentValidator::class);

    $results = $validator->validateTexts([
        'Visit Bloom & Brew.',
        'Visit our cafe at 123 MG Road.',
    ], $facts);

    $this->assertSame('supported', $results[0]['status']);
    $this->assertSame('non_factual', $results[0]['claims'][0]['status']);
    $this->assertEmpty($results[0]['claims'][0]['matched_facts']);

    $this->assertSame('needs_review', $results[1]['status']);
    $this->assertSame('needs_review', $results[1]['claims'][0]['status']);
}
public function test_manual_validation_never_calls_gemini(): void
{
    $facts = [
        [
            'fact_key' => 'business_name',
            'fact_value' => 'Bloom & Brew',
            'source_name' => 'Demo PDF',
        ],
        [
            'fact_key' => 'business_city',
            'fact_value' => 'Mumbai, Maharashtra, India',
            'source_name' => 'Demo PDF',
        ],
        [
            'fact_key' => 'products',
            'fact_value' => 'Specialty Coffee',
            'source_name' => 'Demo PDF',
        ],
    ];

    Http::preventStrayRequests();

    $validator = app(WebsiteContentValidator::class);

    $results = $validator->validateTextsWithoutSemantic(
        [
            'Specialty Coffee.',
            'We have won several awards.',
        ],
        $facts
    );

    $this->assertCount(2, $results);

    // Exact evidence should be accepted.
    $this->assertSame('supported', $results[0]['status']);

    // Unsupported content must remain under review.
    $this->assertSame('needs_review', $results[1]['status']);

    $this->assertSame(
        'needs_review',
        $results[1]['claims'][0]['status']
    );

    // No HTTP request, including Gemini, should occur.
    Http::assertNothingSent();
}
}
