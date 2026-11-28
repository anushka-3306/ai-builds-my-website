<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ExtractedFact;

class WebsiteContentValidator
{
    public function __construct(
        private SemanticFactVerifier $semanticVerifier
    ) {}

    /**
     * Retrieve only verified, source-supported facts.
     */
    public function getTrustedFacts(Business $business): array
    {
        return $business->extractedFacts()
            ->where(
                'verification_status',
                ExtractedFact::STATUS_VERIFIED
            )
            ->where(
                'classification',
                ExtractedFact::CLASSIFICATION_SOURCE_SUPPORTED
            )
            ->with('source:id,source_name,source_type')
            ->get()
            ->map(fn (ExtractedFact $fact) => [
                'fact_key' => $fact->fact_key,
                'fact_value' => $fact->fact_value,
                'evidence_excerpt' => $fact->evidence_excerpt,
                'source_name' => $fact->source?->source_name,
            ])
            ->values()
            ->all();
    }

    /**
     * Expand list-valued facts into individually verifiable items.
     */
    private function expandTrustedFacts(array $trustedFacts): array
    {
        $expandedFacts = [];

        foreach ($trustedFacts as $fact) {
            $factValue = trim($fact['fact_value'] ?? '');

            if ($factValue === '') {
                continue;
            }

            $values = [$factValue];

            if (
                in_array(
                    $fact['fact_key'] ?? '',
                    ['practice_areas', 'services', 'products', 'offerings'],
                    true
                )
                && str_contains($factValue, ',')
            ) {
                $items = array_filter(
                    array_map('trim', explode(',', $factValue))
                );

                $values = array_merge($values, $items);
            }

            foreach (array_unique($values) as $value) {
                $expandedFacts[] = [
                    'fact_key' => $fact['fact_key'],
                    'fact_value' => $value,
                    'evidence_excerpt' => $fact['evidence_excerpt'] ?? null,
                    'source_name' => $fact['source_name'] ?? null,
                ];
            }
        }

        return $expandedFacts;
    }

    /**
     * Validate a single text value.
     *
     * This remains available for individual validation calls.
     * Internally, it delegates to the batch validator.
     */
    public function validateText(
        string $text,
        array $trustedFacts
    ): array {
        $results = $this->validateTexts([$text], $trustedFacts);

        return $results[0] ?? [
            'status' => 'needs_review',
            'message' => 'No validation result was returned.',
            'matched_facts' => [],
            'claims' => [],
        ];
    }
    /**
 * Validate text without making any AI or external API calls.
 *
 * Unmatched claims remain needs_review.
 */
public function validateTextsWithoutSemantic(
    array $texts,
    array $trustedFacts
): array {
    return $this->validateTexts(
        $texts,
        $trustedFacts,
        false
    );
}
    /**
     * Validate multiple text values using a single semantic
     * verification request for all unresolved claims.
     *
     * Stage 1:
     * Perform deterministic exact matching for every claim.
     *
     * Stage 2:
     * Collect unresolved claims across all text values and
     * verify them together using one Gemini API request.
     *
     * Returns one validation result for every input text,
     * preserving the original input order.
     */
public function validateTexts(
    array $texts,
    array $trustedFacts,
    bool $allowSemanticVerification = true
): array {
        $contextOnlyKeys = [
            'business_name',
            'business_category',
        ];

        $substantiveFacts = [];
        $contextFacts = [];

        foreach ($this->expandTrustedFacts($trustedFacts) as $fact) {
            if (
                in_array(
                    $fact['fact_key'] ?? '',
                    $contextOnlyKeys,
                    true
                )
            ) {
                $contextFacts[] = $fact;
                continue;
            }

            $factValue = $this->normalizeText(
                $fact['fact_value'] ?? ''
            );

            if (
                $factValue !== ''
                && mb_strlen($factValue) >= 3
            ) {
                $substantiveFacts[] = $fact;
            }
        }

        $results = [];
        $pendingSemanticClaims = [];
        $pendingClaimLocations = [];

        /*
         * STAGE 1: Exact matching for every input text.
         */
        foreach ($texts as $textIndex => $text) {
            $text = is_string($text) ? $text : '';

            $normalizedText = $this->normalizeText($text);

            if ($normalizedText === '') {
                $results[$textIndex] = [
                    'status' => 'empty',
                    'message' => 'No content was provided.',
                    'matched_facts' => [],
                    'claims' => [],
                ];

                continue;
            }

            $claims = preg_split(
                '/(?<=[.!?])\s+/u',
                trim($text),
                -1,
                PREG_SPLIT_NO_EMPTY
            );

            $claimResults = [];

            foreach ($claims as $claimIndex => $claim) {
                $normalizedClaim = $this->normalizeText($claim);

                if ($normalizedClaim === '') {
                    continue;
                }

                $matchedFacts = [];
                $remainingText = $normalizedClaim;

                /*
                 * First, match substantive verified facts.
                 */
                foreach ($substantiveFacts as $fact) {
                    $factValue = $this->normalizeText(
                        $fact['fact_value']
                    );

                    $pattern = '/(?<![\p{L}\p{N}])'
                        . preg_quote($factValue, '/')
                        . '(?![\p{L}\p{N}])/u';

                    if (preg_match($pattern, $remainingText)) {
                        $matchedFacts[] = [
                            'fact_key' => $fact['fact_key'],
                            'fact_value' => $fact['fact_value'],
                            'source_name' => $fact['source_name'],
                        ];

                        $remainingText = preg_replace(
                            $pattern,
                            ' ',
                            $remainingText
                        );
                    }
                }

                /*
                 * Remove standalone business identity information.
                 */
                foreach ($contextFacts as $fact) {
                    $contextValue = $this->normalizeText(
                        $fact['fact_value'] ?? ''
                    );

                    if ($contextValue !== '') {
                        $pattern = '/(?<![\p{L}\p{N}])'
                            . preg_quote($contextValue, '/')
                            . '(?![\p{L}\p{N}])/u';

                        $remainingText = preg_replace(
                            $pattern,
                            ' ',
                            $remainingText
                        );
                    }
                }

                /*
                 * Remove common grammatical filler words.
                 */
                $remainingText = $this->removeFillerWords(
                    $remainingText
                );

                $isSupported = (
                    !empty($matchedFacts)
                    && trim($remainingText) === ''
                );

                $claimResults[$claimIndex] = [
                    'claim' => $claim,
                    'status' => $isSupported
                        ? 'supported'
                        : 'needs_review',
                    'validation_method' => $isSupported
                        ? 'exact_match'
                        : 'pending_semantic',
                    'matched_facts' => $matchedFacts,
                    'unmatched_content' => $remainingText,
                    'semantic_verification' => null,
                ];

                /*
                 * Store unresolved claims for the global batch.
                 */
                if (!$isSupported) {
                    $pendingSemanticClaims[] = $claim;

                    $pendingClaimLocations[] = [
                        'text_index' => $textIndex,
                        'claim_index' => $claimIndex,
                    ];
                }
            }

            $results[$textIndex] = [
                'status' => 'needs_review',
                'message' => 'Validation is being completed.',
                'matched_facts' => [],
                'claims' => $claimResults,
            ];
        }

        /*
         * STAGE 2: One semantic verification request for
         * all unresolved claims across all input text values.
         */
        if (
    $allowSemanticVerification &&
    !empty($pendingSemanticClaims)
) {
            $semanticResults = $this->semanticVerifier->verifyClaims(
                $pendingSemanticClaims,
                $trustedFacts
            );

            foreach ($pendingClaimLocations as $position => $location) {
                $textIndex = $location['text_index'];
                $claimIndex = $location['claim_index'];

                $semanticResult = $semanticResults[$position]
                    ?? [
                        'status' => 'uncertain',
                        'matched_facts' => [],
                        'unsupported_details' => [],
                        'reason' => 'No semantic verification result was returned.',
                    ];

              $semanticStatus = $semanticResult['status'] ?? 'uncertain';

$claimSupported = (
    $semanticStatus === 'supported'
    && !empty($semanticResult['matched_facts'])
    && empty($semanticResult['unsupported_details'])
);

$claimNonFactual = (
    $semanticStatus === 'non_factual'
    && empty($semanticResult['matched_facts'])
    && empty($semanticResult['unsupported_details'])
);

                $results[$textIndex]['claims'][$claimIndex]['status'] =
    $claimSupported
        ? 'supported'
        : ($claimNonFactual ? 'non_factual' : 'needs_review');

                $results[$textIndex]['claims'][$claimIndex]['validation_method'] =
                    'semantic';

                /*
                 * Preserve any supporting evidence even when
                 * other parts of the claim remain unsupported.
                 */
                if (!empty($semanticResult['matched_facts'])) {
                    $results[$textIndex]['claims'][$claimIndex]['matched_facts'] =
                        $semanticResult['matched_facts'];
                }

                $results[$textIndex]['claims'][$claimIndex]['unmatched_content'] =
    ($claimSupported || $claimNonFactual)
        ? ''
        : $results[$textIndex]['claims'][$claimIndex]['unmatched_content'];

                $results[$textIndex]['claims'][$claimIndex]['semantic_verification'] =
                    $semanticResult;
            }
        }

        /*
         * STAGE 3: Recalculate the final status and evidence
         * independently for each original text value.
         */
        foreach ($results as $textIndex => &$result) {
            if (($result['status'] ?? '') === 'empty') {
                continue;
            }

            $claimResults = $result['claims'] ?? [];

            ksort($claimResults);

            $claimResults = array_values($claimResults);

            $allClaimsSupported = (
                !empty($claimResults)
                && collect($claimResults)->every(
                    fn (array $claim) =>
                        in_array(
    $claim['status'],
    ['supported', 'non_factual'],
    true
)
                )
            );

            $allMatchedFacts = [];

            foreach ($claimResults as $claimResult) {
                foreach (
                    $claimResult['matched_facts'] ?? []
                    as $matchedFact
                ) {
                    $allMatchedFacts[] = $matchedFact;
                }
            }

            $finalStatus = $allClaimsSupported
                ? 'supported'
                : 'needs_review';

            $result = [
                'status' => $finalStatus,
                'message' => $finalStatus === 'supported'
                    ? 'All claims are supported by verified source information.'
                    : 'One or more claims require factual review.',
                'matched_facts' => array_values(
                    array_unique($allMatchedFacts, SORT_REGULAR)
                ),
                'claims' => $claimResults,
            ];
        }

        unset($result);

        /*
         * Preserve the original input ordering.
         */
        ksort($results);

        return array_values($results);
    }

    /**
     * Remove common grammatical words from unmatched text.
     */
    private function removeFillerWords(string $text): string
    {
        $fillerWords = [
            'a', 'an', 'the',
            'is', 'are', 'was', 'were',
            'be', 'been', 'being',
            'and', 'or', 'but',
            'of', 'to', 'for', 'with',
            'in', 'on', 'at', 'by',
            'from', 'as',
            'we', 'our', 'us',
            'that', 'this',
            'provides', 'provide',
            'offering', 'offers',
        ];

        $words = preg_split(
            '/\s+/',
            trim($text),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $remainingWords = array_filter(
            $words,
            fn ($word) => !in_array(
                $word,
                $fillerWords,
                true
            )
        );

        return trim(implode(' ', $remainingWords));
    }

    /**
     * Normalize text for conservative matching.
     */
    private function normalizeText(string $text): string
    {
        $text = mb_strtolower($text);

        $text = preg_replace(
            '/[^\p{L}\p{N}\s]/u',
            ' ',
            $text
        );

        return trim(
            preg_replace('/\s+/', ' ', $text)
        );
    }
}
