<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ExtractedFact;

class WebsiteContentValidator
{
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
     * Validate generated text claim by claim.
     *
     * A verified phrase cannot approve additional unsupported
     * information appearing in the same sentence.
     */
    public function validateText(
        string $text,
        array $trustedFacts
    ): array {
        $normalizedText = $this->normalizeText($text);

        if ($normalizedText === '') {
            return [
                'status' => 'empty',
                'message' => 'No content was provided.',
                'matched_facts' => [],
                'claims' => [],
            ];
        }

        $contextOnlyKeys = [
            'business_name',
            'business_category',
        ];

        $substantiveFacts = [];
        $contextFacts = [];

        foreach ($trustedFacts as $fact) {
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
                $factValue !== '' &&
                mb_strlen($factValue) >= 15
            ) {
                $substantiveFacts[] = $fact;
            }
        }

        // Divide the generated content into individual claims.
        $claims = preg_split(
            '/(?<=[.!?])\s+/u',
            trim($text),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $claimResults = [];
        $allMatchedFacts = [];
        $allClaimsSupported = true;

        foreach ($claims as $claim) {
            $normalizedClaim = $this->normalizeText($claim);

            if ($normalizedClaim === '') {
                continue;
            }

            $matchedFacts = [];
            $remainingText = $normalizedClaim;

            // Find and remove directly matched verified facts.
            foreach ($substantiveFacts as $fact) {
                $factValue = $this->normalizeText(
                    $fact['fact_value']
                );

                if (str_contains($remainingText, $factValue)) {
                    $matchedFacts[] = [
                        'fact_key' => $fact['fact_key'],
                        'fact_value' => $fact['fact_value'],
                        'source_name' => $fact['source_name'],
                    ];

                    $remainingText = str_replace(
                        $factValue,
                        ' ',
                        $remainingText
                    );
                }
            }

            // Business names and categories provide context only.
            foreach ($contextFacts as $fact) {
                $contextValue = $this->normalizeText(
                    $fact['fact_value'] ?? ''
                );

                if ($contextValue !== '') {
                    $remainingText = str_replace(
                        $contextValue,
                        ' ',
                        $remainingText
                    );
                }
            }

            // Remove common grammatical words that may remain
            // after removing a directly matched verified phrase.
            $remainingText = $this->removeFillerWords(
                $remainingText
            );

            $hasUnsupportedContent = trim($remainingText) !== '';

            $isSupported = (
                !empty($matchedFacts) &&
                !$hasUnsupportedContent
            );

            if (!$isSupported) {
                $allClaimsSupported = false;
            }

            foreach ($matchedFacts as $matchedFact) {
                $allMatchedFacts[] = $matchedFact;
            }

            $claimResults[] = [
                'claim' => $claim,
                'status' => $isSupported
                    ? 'supported'
                    : 'needs_review',
                'matched_facts' => $matchedFacts,
                'unmatched_content' => $remainingText,
            ];
        }

        $finalStatus = (
            !empty($claimResults) &&
            $allClaimsSupported
        ) ? 'supported' : 'needs_review';

        return [
            'status' => $finalStatus,
            'message' => $finalStatus === 'supported'
                ? 'All claims directly match verified source information.'
                : 'One or more claims contain unmatched information and require review.',
            'matched_facts' => $allMatchedFacts,
            'claims' => $claimResults,
        ];
    }

    /**
     * Remove common grammatical words from unmatched text.
     *
     * This is not a semantic check. It only helps distinguish
     * grammatical connectors from potentially factual content.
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
