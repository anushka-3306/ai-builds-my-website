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

        $prompt = $this->buildPrompt($business, $source->extracted_text);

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
                    !in_array($fact['classification'] ?? null, $allowedClassifications, true) ||
                    ($fact['relevance'] ?? null) !== 'business_relevant'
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

    private function buildPrompt(Business $business, string $sourceText): string
    {
        $businessContext = json_encode([
            'business_name' => $business->name,
            'business_category' => $business->business_type,
            'business_city' => $business->city,
            'business_description' => $business->description,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        return <<<PROMPT
You are a strict business-information extraction system for an AI website builder.

Your task is to extract useful, factual information about the SPECIFIC BUSINESS described below.

BUSINESS CONTEXT:
{$businessContext}

IMPORTANT: The source may contain general webpage content, technical documentation, legal policies, unrelated information, or information about another organization.

Only extract facts that genuinely describe the business whose website is being created.

BUSINESS RELEVANCE RULES:

A fact is business_relevant only if it provides useful information about this specific business, such as:

- Business name and identity.
- Business category and description.
- Products, services, menu items, and offerings.
- Product or service descriptions.
- Physical location and address.
- Contact details, phone numbers, and email addresses.
- Opening hours and business availability.
- Pricing explicitly associated with the business.
- Business-specific features, facilities, and amenities.
- Business-specific policies and customer information.
- Social media profiles and official business links.
- Other information that would genuinely help a visitor understand or contact this business.

A fact is NOT business_relevant if it describes:

- Generic website or domain information.
- Domain registration, domain availability, or DNS.
- Technical documentation, APIs, hosting, or infrastructure.
- Generic website security or service limitations.
- Copyright notices unrelated to the business.
- General recommendations or instructions.
- Generic legal disclaimers or technical policies.
- Information about an unrelated organization.
- Webpage metadata that does not describe the business.
- Dates describing document revisions rather than business events.

CRITICAL RELEVANCE TEST:

Before extracting each fact, ask:

"Would a visitor to this specific business's website find this information useful for understanding its products, services, location, identity, or customer experience?"

If the answer is no, DO NOT extract it.

For example:
- "We serve specialty coffee and fresh bakery products" can be relevant.
- "Our shop is located in Mumbai" can be relevant.
- "Example domains are reserved for documentation purposes" is NOT relevant.
- "This service is not designed for production applications" is NOT relevant.
- "Last revised 2026-09-27" is NOT a business revision date unless explicitly stated to describe the business.

STRICT EXTRACTION RULES:

1. Never invent, assume, infer, or fabricate business information.
2. Extract only facts explicitly supported by the source.
3. Do not treat information about another organization as information about this business.
4. If the source is unrelated to the business, return an empty facts array.
5. Do not extract generic technical information just because it appears in the source.
6. Classify each relevant fact as exactly one of:

   - source_supported: Explicitly presented as actual information about this business.
   - illustrative: Explicitly described as fictional, sample, hypothetical, or illustrative.
   - needs_confirmation: Business-related information that is ambiguous or uncertain.

7. Never classify irrelevant information as source_supported.
8. Preserve exact values, names, and wording wherever possible.
9. evidence_excerpt must be a short, exact excerpt from the source supporting the fact.
10. confidence_score must be a number between 0 and 1 representing extraction confidence, not real-world verification.
11. List missing business information separately. Do not fill gaps yourself.
12. Do not mark a missing field as missing if the source actually provides it.
13. Do not invent missing-information reasons based on assumptions.
14. Return empty arrays when the source contains no relevant business information.

Return ONLY valid JSON in this exact structure:

{
  "facts": [
    {
      "fact_key": "business_name",
      "fact_value": "Example Business",
      "classification": "source_supported",
      "relevance": "business_relevant",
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

Every fact MUST include relevance:
- business_relevant
- irrelevant

Never omit this field.

SOURCE TEXT:
{$sourceText}
PROMPT;
    }
}
