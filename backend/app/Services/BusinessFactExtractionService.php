<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessSource;
use App\Models\ExtractedFact;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BusinessFactExtractionService
{
    public function __construct(
        private GeminiService $gemini
    ) {}

    public function extract(Business $business, BusinessSource $source): array
    {
        if ($source->business_id !== $business->id) {
            throw new RuntimeException('Source does not belong to this business.');
        }

        if (empty($source->extracted_text)) {
            throw new RuntimeException('The source has no extracted text.');
        }

        $prompt = $this->buildPrompt($source->extracted_text);

        $response = $this->gemini->generateText($prompt);

        try {
            $result = json_decode($response, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new RuntimeException('Gemini returned invalid JSON.', 0, $e);
        }

        if (
            !is_array($result) ||
            !isset($result['facts']) ||
            !is_array($result['facts']) ||
            !isset($result['missing_information']) ||
            !is_array($result['missing_information'])
        ) {
            throw new RuntimeException('Gemini returned an unexpected extraction structure.');
        }

        $allowedClassifications = [
            'source_supported',
            'illustrative',
            'needs_confirmation',
        ];

        $savedFacts = DB::transaction(function () use (
            $business,
            $source,
            $result,
            $allowedClassifications
        ) {
            $facts = [];

            foreach ($result['facts'] as $fact) {
                if (
                    !is_array($fact) ||
                    empty($fact['fact_key']) ||
                    !isset($fact['fact_value']) ||
                    !in_array($fact['classification'] ?? null, $allowedClassifications, true)
                ) {
                    continue;
                }

                $confidence = $fact['confidence_score'] ?? null;

                if (
                    !is_numeric($confidence) ||
                    $confidence < 0 ||
                    $confidence > 1
                ) {
                    $confidence = null;
                }

                $facts[] = ExtractedFact::create([
                    'business_id' => $business->id,
                    'business_source_id' => $source->id,
                    'fact_key' => $fact['fact_key'],
                    'fact_value' => $fact['fact_value'],
                    'classification' => $fact['classification'],
                    'evidence_excerpt' => $fact['evidence_excerpt'] ?? null,
                    'confidence_score' => $confidence,
                    'verification_status' => 'pending',
                ]);
            }

            return $facts;
        });

        return [
            'facts_saved' => count($savedFacts),
            'facts' => $savedFacts,
            'missing_information' => $result['missing_information'],
        ];
    }

    private function buildPrompt(string $sourceText): string
    {
        return <<<PROMPT
You are a careful business-information extraction system.

Extract business facts from the source text below.

STRICT RULES:
1. Never invent or assume business information.
2. Extract only information explicitly present in the source.
3. Classify each fact as exactly one of:
   - source_supported: explicitly presented as actual business information.
   - illustrative: explicitly described as fictional, sample, hypothetical, or illustrative.
   - needs_confirmation: ambiguous or uncertain information.
4. Do not treat illustrative facts as confirmed business information.
5. Preserve exact values, names, and wording wherever possible.
6. evidence_excerpt must be a short, exact excerpt from the source supporting the fact.
7. confidence_score must be a number between 0 and 1 representing extraction confidence, not real-world verification.
8. List missing business information separately. Do not fill gaps yourself.
9. If the source does not contain enough information, return empty arrays rather than guessing.

Return only valid JSON in this exact structure:

{
  "facts": [
    {
      "fact_key": "business_name",
      "fact_value": "Example Business",
      "classification": "source_supported",
      "confidence_score": 0.99,
      "evidence_excerpt": "Exact supporting text from the source"
    }
  ],
  "missing_information": [
    {
      "field": "opening_hours",
      "reason": "Opening hours are not provided in the source."
    }
  ]
}

SOURCE TEXT:
{$sourceText}
PROMPT;
    }
}