<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    /**
     * Generate structured JSON text using the Gemini API.
     * Used by existing fact extraction and website generation.
     */
    public function generateText(string $prompt): string
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        if (empty($apiKey)) {
            throw new RuntimeException(
                'Gemini API key is not configured.'
            );
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $response = Http::timeout(90)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
            ->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.1,
                ],
            ]);

        if ($response->failed()) {
            $message = $response->json('error.message')
                ?? 'Unknown Gemini API error.';

            throw new RuntimeException(
                "Gemini API error ({$response->status()}): {$message}"
            );
        }

        $text = $response->json(
            'candidates.0.content.parts.0.text'
        );

        if (empty($text)) {
            throw new RuntimeException(
                'Gemini returned an empty response.'
            );
        }

        return $text;
    }

    /**
     * Research a business using Gemini Google Search grounding.
     *
     * Returns research text and the actual web sources supplied
     * in Google's grounding metadata.
     */
    public function researchWithGoogleSearch(string $prompt): array
    {
        $apiKey = config('services.gemini.api_key');
        $model = config('services.gemini.model');

        if (empty($apiKey)) {
            throw new RuntimeException(
                'Gemini API key is not configured.'
            );
        }

        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

        $response = Http::connectTimeout(20)
    ->timeout(240)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
            ])
            ->post($endpoint, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'tools' => [
                    [
                        'google_search' => new \stdClass(),
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 1.0,
                ],
            ]);

        if ($response->failed()) {
            $message = $response->json('error.message')
                ?? 'Unknown Gemini API error.';

            throw new RuntimeException(
                "Gemini research API error ({$response->status()}): {$message}"
            );
        }

        $candidate = $response->json('candidates.0');

        if (empty($candidate)) {
            throw new RuntimeException(
                'Gemini returned no research candidate.'
            );
        }

        // Combine text parts returned by Gemini.
        $parts = data_get($candidate, 'content.parts', []);

        $textParts = [];

        foreach ($parts as $part) {
            if (!empty($part['text'])) {
                $textParts[] = $part['text'];
            }
        }

        $researchText = trim(implode("\n", $textParts));

        if ($researchText === '') {
            throw new RuntimeException(
                'Gemini returned empty research results.'
            );
        }

        // Extract grounded web sources.
        $groundingMetadata = $candidate['groundingMetadata'] ?? [];
         \Illuminate\Support\Facades\Log::info(
    'Gemini grounding diagnostic',
    [
        'candidate_keys' => array_keys($candidate),
        'grounding_metadata' => $groundingMetadata,
        'prompt_feedback' => $response->json('promptFeedback'),
        'finish_reason' => $candidate['finishReason'] ?? null,
    ]
);
        $groundingChunks = $groundingMetadata['groundingChunks'] ?? [];

        $sources = [];

        foreach ($groundingChunks as $chunk) {
            $web = $chunk['web'] ?? null;

            if (empty($web['uri'])) {
                continue;
            }

            $url = $web['uri'];

            $sources[$url] = [
                'title' => $web['title'] ?? $url,
                'url' => $url,
            ];
        }

        // Capture the actual Google Search queries, when available.
        $searchQueries = $groundingMetadata['webSearchQueries'] ?? [];

        return [
            'text' => $researchText,
            'sources' => array_values($sources),
            'search_queries' => $searchQueries,
            'grounding_metadata' => $groundingMetadata,
        ];
    }
}
