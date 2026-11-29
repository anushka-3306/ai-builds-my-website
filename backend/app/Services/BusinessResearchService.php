<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessSource;
use App\Models\ExtractedFact;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BusinessResearchService
{
    public function __construct(
        private GeminiService $gemini
    ) {}

    /**
     * Research a business using grounded Google Search results.
     *
     * All discovered facts remain pending owner confirmation.
     */
    public function research(Business $business): array
    {
        $prompt = $this->buildResearchPrompt($business);

        $result = $this->gemini->researchWithGoogleSearch($prompt);

        $sources = $result['sources'] ?? [];

        if (empty($sources)) {
            throw new RuntimeException(
                'No grounded web sources were returned. Please try the research again.'
            );
        }

        $researchData = $this->parseResearchResponse(
            $result['text'] ?? ''
        );

        $allowedUrls = array_column($sources, 'url');

        $saved = DB::transaction(function () use (
            $business,
            $result,
            $researchData,
            $sources,
            $allowedUrls
        ) {
            $source = BusinessSource::create([
                'business_id' => $business->id,
                'source_type' => 'web_research',
                'source_name' => 'Web research - ' . now()->format('d M Y, h:i A'),
                'source_url' => null,
                'processing_status' => 'completed',
                'extracted_text' => $result['text'],
                'metadata' => [
                    'research_provider' => 'Gemini Google Search',
                    'model' => config('services.gemini.model'),
                    'search_queries' => $result['search_queries'] ?? [],
                    'sources' => $sources,
                    'grounding_metadata' => $result['grounding_metadata'] ?? [],
                ],
            ]);

            $facts = [];

            foreach ($researchData['facts'] as $fact) {
                if (
                    !is_array($fact) ||
                    empty($fact['fact_key']) ||
                    empty($fact['fact_value'])
                ) {
                    continue;
                }

                $factUrls = $fact['source_urls'] ?? [];

                if (!is_array($factUrls)) {
                    continue;
                }

                // A finding must reference at least one URL
                // actually returned by Google's grounding metadata.
                $validUrls = array_values(array_unique(
                    array_intersect($factUrls, $allowedUrls)
                ));

                if (empty($validUrls)) {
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
                    'fact_key' => trim($fact['fact_key']),
                    'fact_value' => trim($fact['fact_value']),
                    'classification' => ExtractedFact::CLASSIFICATION_NEEDS_CONFIRMATION,
                    'evidence_excerpt' => $this->buildEvidenceExcerpt(
                        $fact['evidence_excerpt'] ?? null,
                        $validUrls,
                        $sources
                    ),
                    'confidence_score' => $confidence,
                    'verification_status' => ExtractedFact::STATUS_PENDING,
                ]);
            }

            return [
                'source' => $source,
                'facts' => $facts,
            ];
        });

        return [
            'message' => 'Business web research completed. Review all findings before confirming them.',
            'research_source' => $saved['source'],
            'facts_saved' => count($saved['facts']),
            'facts' => $saved['facts'],
            'sources' => $sources,
            'search_queries' => $result['search_queries'] ?? [],
            'search_entry_point' => data_get(
                $result,
                'grounding_metadata.searchEntryPoint'
            ),
        ];
    }

    /**
     * Parse the JSON requested in the grounded response.
     */
    private function parseResearchResponse(string $text): array
    {
        $cleaned = trim($text);

        // Remove optional Markdown code fences.
        $cleaned = preg_replace(
            '/^```(?:json)?\s*|\s*```$/i',
            '',
            $cleaned
        );

        try {
            $data = json_decode(
                $cleaned,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            throw new RuntimeException(
                'Gemini returned an invalid research structure. Please retry.',
                0,
                $exception
            );
        }

        if (
            !is_array($data) ||
            !isset($data['facts']) ||
            !is_array($data['facts'])
        ) {
            throw new RuntimeException(
                'Gemini returned an unexpected research structure.'
            );
        }

        return $data;
    }

    /**
     * Keep evidence and grounded source URLs together.
     */
    private function buildEvidenceExcerpt(
        ?string $excerpt,
        array $urls,
        array $sources
    ): string {
        $sourceDetails = [];

        foreach ($sources as $source) {
            if (in_array($source['url'] ?? null, $urls, true)) {
                $sourceDetails[] =
                    ($source['title'] ?? 'Web source')
                    . ': '
                    . $source['url'];
            }
        }

        $evidence = trim((string) $excerpt);

        return $evidence
            . "\n\nResearch sources:\n"
            . implode("\n", $sourceDetails);
    }

    /**
     * Build the business-specific web research prompt.
     */

private function buildResearchPrompt(Business $business): string
{
    $context = json_encode([
        'business_name' => $business->name,
        'business_category' => $business->business_type,
        'business_city' => $business->city,
        'business_description' => $business->description,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    return <<<PROMPT
You are a careful business research assistant for SiteCraft AI.

Research this SPECIFIC business using Google Search.

BUSINESS INFORMATION:
{$context}

RESEARCH OBJECTIVE:

Find publicly available, useful information about this exact business.

Research:
1. Business identity and background.
2. Products and services.
3. Product categories and named offerings.
4. Physical locations and addresses.
5. Public contact details.
6. Published opening hours.
7. Public prices and pricing information.
8. Customer-facing facilities and features.
9. Official website and social media profiles.
10. Business history, mission and publicly stated values.

STRICT ACCURACY RULES:

- Use actual Google Search results.
- Prioritise official business websites and profiles.
- Never invent or assume facts.
- Do not confuse businesses with similar names.
- Do not infer prices, addresses, contact details or opening hours.
- Do not present third-party claims as official statements.
- Do not include internal employee information.
- Exclude generic industry information.
- Omit information that cannot be reliably established.

CITATION RULES:

- Ground every factual statement in retrieved web sources.
- Include citations in the natural-language response.
- Use the citations provided by Google Search grounding.
- Do not invent URLs or citations.
- Prefer sources directly associated with the business.

RESPONSE FORMAT:

Write a clear, concise research report in ordinary prose.

Organise the findings under descriptive headings.
Use bullet points for individual findings.
Cite the relevant sources alongside the statements.

Do NOT return JSON.
Do NOT use Markdown code fences.
Do NOT generate a JSON object or JSON array.
Do NOT invent source links.

If reliable information is unavailable, clearly state that it could not be established.

PROMPT;
}

}
