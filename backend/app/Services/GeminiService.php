<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiService
{
    /**
     * Generate text using the Gemini API.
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
}