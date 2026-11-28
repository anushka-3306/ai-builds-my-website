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
}
