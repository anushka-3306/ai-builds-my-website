<?php

namespace App\Services;

use App\Models\Business;
use App\Models\ExtractedFact;
use App\Models\WebsiteGeneration;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class WebsiteGenerationService
{
    public function __construct(
        private GeminiService $gemini,
        private WebsiteContentValidator $contentValidator
    ) {}

    /**
     * Retrieve verified, source-supported business facts.
     */
    public function getVerifiedBusinessFacts(Business $business): array
    {
        $facts = $business->extractedFacts()
            ->where(
                'verification_status',
                ExtractedFact::STATUS_VERIFIED
            )
            ->where(
                'classification',
                ExtractedFact::CLASSIFICATION_SOURCE_SUPPORTED
            )
            ->with('source:id,source_name,source_type')
            ->get();

        if ($facts->isEmpty()) {
            throw new RuntimeException(
                'No verified business facts are available for website generation.'
            );
        }

        return $facts->map(fn (ExtractedFact $fact) => [
            'fact_key' => $fact->fact_key,
            'fact_value' => $fact->fact_value,
            'evidence_excerpt' => $fact->evidence_excerpt,
            'source' => $fact->source?->source_name,
        ])->values()->all();
    }

    /**
     * Identify the business category from verified facts.
     */
    private function getBusinessCategory(array $facts): string
    {
        foreach ($facts as $fact) {
            if ($fact['fact_key'] === 'business_category') {
                return $fact['fact_value'];
            }
        }

        return 'General Business';
    }

    /**
     * Build a category-aware website generation prompt.
     */
    private function buildGenerationPrompt(array $facts): string
    {
        $verifiedFacts = json_encode(
            $facts,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );

        $category = $this->getBusinessCategory($facts);

        return <<<PROMPT
You are an expert website designer, UX architect and
conversion-focused copywriter.

Your task is to create a professional, visually appealing,
responsive website for a business.

BUSINESS CATEGORY:
{$category}

VERIFIED BUSINESS FACTS:
{$verifiedFacts}

FACTUAL ACCURACY RULES:

1. Every factual business claim must be supported by the
   verified facts provided above.

2. Never invent business history, services, products,
   prices, contact details, testimonials, achievements,
   customer experiences or business statistics.

3. Do not assume that a business offers something simply
   because it is common in its industry.

4. Do not use unsupported marketing claims.

5. Missing information must remain empty, null or omitted.

6. Design decisions such as colours, typography, spacing,
   layout and decorative elements may be creative.

7. Never turn illustrative information into factual claims.

8. Do not generate fake addresses, telephone numbers,
   email addresses, opening hours or social media links.

9. Do not add adjectives or descriptive phrases that imply
   unverified business qualities. Words such as exquisite,
   premium, exceptional, authentic, expertly prepared,
   handcrafted, curated, vibrant, welcoming and luxurious
   must not be used unless explicitly supported by evidence.

10. Do not expand a short verified fact into a longer
    descriptive claim. For example, "specialty coffee"
    does not establish sourcing methods, preparation
    techniques, flavour profiles or quality standards.

11. Every sentence describing the business must be traceable
    to one or more verified facts.

12. Do not create an address from a city name. A verified
    city may be displayed as a city, but must never be
    presented as a complete street address.

13. Do not use phrases implying customer experiences,
    business promises or operational practices unless
    explicitly supported by verified facts.

14. Prefer concise, factual copy over elaborate marketing
    language.

WEBSITE STRUCTURE:

Design the website according to the actual business category.

Choose sections that are relevant to this business rather
than using a fixed template for every business.

Examples of possible section types:

- hero
- about
- services
- products
- offerings
- menu
- practice_areas
- team
- portfolio
- gallery
- testimonials
- faq
- contact
- location

These are examples, not mandatory sections.

Only include sections that can be populated using verified
information.

If a potentially useful section lacks verified information,
omit it rather than inventing content.

DESIGN REQUIREMENTS:

- Create a visually distinctive website.
- Use a coherent colour palette.
- Maintain consistent typography.
- Establish a clear visual hierarchy.
- Use layouts appropriate for the business category.
- Ensure responsive desktop and mobile presentation.
- Avoid repetitive section layouts.
- Make the design feel professionally art-directed.

SECTION CONTENT:

Each section should contain:

- A unique section_key.
- A human-readable section_name.
- A numerical position.
- A content object.

Use structured content rather than HTML.

For sections containing multiple items, use an items array.
Every item must be supported by verified facts.

RESPONSE FORMAT:

Return ONLY valid JSON.

Use this structure:

{
    "website": {
        "title": "Business name",
        "theme": {
            "style": "modern",
            "primary_color": "#000000",
            "secondary_color": "#FFFFFF",
            "background_color": "#FFFFFF",
            "font_style": "modern"
        }
    },
    "sections": [
        {
            "section_key": "hero",
            "section_name": "Home",
            "position": 1,
            "content": {
                "headline": "Business name",
                "description": "",
                "cta_text": null
            }
        }
    ]
}

Do not include Markdown fences or explanations.
PROMPT;
    }

    /**
     * Convert generation facts into the format expected
     * by WebsiteContentValidator.
     */
    private function prepareTrustedFacts(array $facts): array
    {
        return array_map(fn (array $fact) => [
            'fact_key' => $fact['fact_key'],
            'fact_value' => $fact['fact_value'],
            'evidence_excerpt' => $fact['evidence_excerpt'] ?? null,
            'source_name' => $fact['source'] ?? null,
        ], $facts);
    }

    /**
     * Normalize text for comparing context-only labels.
     */
    private function normalizeForComparison(string $text): string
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

    /**
     * Check whether a text value is just a business identity label.
     *
     * A standalone business name or category is not treated
     * as a substantive factual claim.
     */
    private function isContextOnlyLabel(
        string $text,
        array $trustedFacts
    ): bool {
        $normalizedText = $this->normalizeForComparison($text);

        foreach ($trustedFacts as $fact) {
            if (!in_array(
                $fact['fact_key'] ?? '',
                ['business_name', 'business_category'],
                true
            )) {
                continue;
            }

            $normalizedFact = $this->normalizeForComparison(
                $fact['fact_value'] ?? ''
            );

            if (
                $normalizedFact !== '' &&
                $normalizedText === $normalizedFact
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Recognize a limited set of generic structural headings.
     *
     * Only the headline field is eligible. Other text fields,
     * including descriptions and item descriptions, are still
     * checked by the factual validator.
     */
    private function isStructuralHeading(
        string $text,
        ?string $fieldKey,
        string $sectionKey,
        array $trustedFacts
    ): bool {
        if ($fieldKey !== 'headline') {
            return false;
        }

        $normalizedText = mb_strtolower(trim($text));

        $businessNames = [];

        foreach ($trustedFacts as $fact) {
            if (($fact['fact_key'] ?? '') === 'business_name') {
                $businessNames[] = mb_strtolower(
                    trim($fact['fact_value'] ?? '')
                );
            }
        }

        $businessName = $businessNames[0] ?? '';

        $allowedHeadings = [
            'hero' => [
                'home',
            ],
            'about' => [
                'about us',
                'about',
            ],
            'practice_areas' => [
                'our practice areas',
                'practice areas',
            ],
            'services' => [
                'our services',
                'services',
            ],
            'products' => [
                'our products',
                'products',
            ],
            'offerings' => [
                'our offerings',
                'offerings',
            ],
            'menu' => [
                'our menu',
                'menu',
            ],
            'contact' => [
                'contact us',
                'contact',
            ],
            'location' => [
                'our location',
                'location',
            ],
            'team' => [
                'our team',
                'team',
            ],
            'portfolio' => [
                'our portfolio',
                'portfolio',
            ],
            'gallery' => [
                'our gallery',
                'gallery',
            ],
            'testimonials' => [
                'testimonials',
            ],
            'faq' => [
                'frequently asked questions',
                'faqs',
            ],
        ];

        $headings = $allowedHeadings[$sectionKey] ?? [];

        if (in_array($normalizedText, $headings, true)) {
            return true;
        }

        // Allow conventional identity-based headings such as
        // "About Lexora Legal" and "Contact Lexora Legal".
        if ($businessName !== '') {
            $identityHeadings = [
                'about ' . $businessName,
                'contact ' . $businessName,
            ];

            if (in_array($normalizedText, $identityHeadings, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Collect all substantive text values from website sections.
     *
     * CTA labels and button labels are excluded because they
     * are interface text rather than factual business claims.
     */
    private function collectSectionText(
        array $content,
        string $sectionKey,
        array $trustedFacts
    ): array {
        $textValues = [];

        $collectText = function (
            mixed $value,
            ?string $key = null,
            string $path = ''
        ) use (
            &$collectText,
            &$textValues,
            $sectionKey,
            $trustedFacts
        ): void {
            if (in_array(
                $key,
                ['cta_text', 'button_text'],
                true
            )) {
                return;
            }

            if (is_string($value) && trim($value) !== '') {
                if ($this->isContextOnlyLabel($value, $trustedFacts)) {
                    return;
                }

                if ($this->isStructuralHeading(
                    $value,
                    $key,
                    $sectionKey,
                    $trustedFacts
                )) {
                    return;
                }

                $textValues[] = [
                    'text' => $value,
                    'field_key' => $key,
                    'path' => $path,
                    'section_key' => $sectionKey,
                ];

                return;
            }

            if (is_array($value)) {
                foreach ($value as $childKey => $childValue) {
                    $childPath = $path === ''
                        ? (string) $childKey
                        : $path . '.' . $childKey;

                    $collectText(
                        $childValue,
                        is_string($childKey) ? $childKey : null,
                        $childPath
                    );
                }
            }
        };

        $collectText($content);

        return $textValues;
    }

    /**
     * Validate every generated website section using one
     * website-wide batch validation operation.
     *
     * The validator's validateTexts() method must return one
     * result for each submitted text value, in the same order.
     */
 private function validateGeneratedSections(
    array &$sections,
    array $facts,
    bool $allowSemanticVerification = true
): array {
        $trustedFacts = $this->prepareTrustedFacts($facts);

        $allTextEntries = [];

        // First pass: collect all substantive text across the
        // complete website before invoking factual validation.
        foreach ($sections as $sectionIndex => $section) {
            $entries = $this->collectSectionText(
                $section['content'],
                $section['section_key'],
                $trustedFacts
            );

            foreach ($entries as $entry) {
                $entry['section_index'] = $sectionIndex;

                $allTextEntries[] = $entry;
            }
        }

        // One call for the complete website.
        // Exact matches and semantic verification will be
        // handled inside WebsiteContentValidator.
       $validationResults = $this->contentValidator->validateTexts(
    array_column($allTextEntries, 'text'),
    $trustedFacts,
    $allowSemanticVerification
);

        if (count($validationResults) !== count($allTextEntries)) {
            throw new RuntimeException(
                'The factual validator returned an unexpected number of results.'
            );
        }

        // Prepare independent validation containers for sections.
        $sectionValidations = [];

        foreach ($sections as $index => $section) {
            $sectionValidations[$index] = [
                'status' => 'needs_review',
                'claims' => [],
                'matched_facts' => [],
            ];
        }

        // Map each batch result back to its original section.
        foreach ($allTextEntries as $index => $entry) {
            $validation = $validationResults[$index];
            $sectionIndex = $entry['section_index'];

            foreach ($validation['claims'] ?? [] as $claim) {
                $sectionValidations[$sectionIndex]['claims'][] = $claim;
            }

            foreach ($validation['matched_facts'] ?? [] as $fact) {
                $sectionValidations[$sectionIndex]['matched_facts'][] = $fact;
            }
        }

        // Determine section-level and website-level statuses.
        $sectionResults = [];
        $allSectionsSupported = true;

        foreach ($sections as $index => &$section) {
            $claims = $sectionValidations[$index]['claims'];

            $sectionStatus = (
    !empty($claims) &&
    collect($claims)->every(
        fn (array $claim) => in_array(
            $claim['status'] ?? null,
            ['supported', 'non_factual'],
            true
        )
    )
) ? 'supported' : 'needs_review';

            $sectionValidation = [
                'status' => $sectionStatus,
                'claims' => $claims,
                'matched_facts' => array_values(
                    array_unique(
                        $sectionValidations[$index]['matched_facts'],
                        SORT_REGULAR
                    )
                ),
            ];

            $section['validation'] = $sectionValidation;

            if ($sectionStatus !== 'supported') {
                $allSectionsSupported = false;
            }

            $sectionResults[] = [
                'section_key' => $section['section_key'],
                'section_name' => $section['section_name'],
                'status' => $sectionStatus,
                'claims' => $sectionValidation['claims'],
                'matched_facts' => $sectionValidation['matched_facts'],
            ];
        }

        unset($section);

        return [
            'status' => (
                $allSectionsSupported &&
                !empty($sectionResults)
            ) ? 'supported' : 'needs_review',
            'sections' => $sectionResults,
        ];
    }
    /**
 * Validate edited website sections without using AI.
 *
 * This method reuses the existing website-wide validation
 * logic but disables semantic verification.
 */
public function validateEditedSections(
    Business $business,
    array &$sections
): array {
    $facts = $this->getVerifiedBusinessFacts($business);

    return $this->validateGeneratedSections(
        $sections,
        $facts,
        false
    );
}
    /**
     * Generate and validate structured website content.
     */
    public function generateWebsite(Business $business): array
    {
        $facts = $this->getVerifiedBusinessFacts($business);

        $prompt = $this->buildGenerationPrompt($facts);

        $response = $this->gemini->generateText($prompt);

        try {
            $result = json_decode(
                $response,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $e) {
            throw new RuntimeException(
                'Gemini returned invalid JSON.',
                previous: $e
            );
        }

        if (
            !is_array($result) ||
            !isset($result['website']) ||
            !is_array($result['website']) ||
            !isset($result['sections']) ||
            !is_array($result['sections']) ||
            empty($result['sections'])
        ) {
            throw new RuntimeException(
                'Gemini returned an invalid website structure.'
            );
        }

        $theme = $result['website']['theme'] ?? null;

        if (!is_array($theme)) {
            throw new RuntimeException(
                'Gemini returned an invalid website theme.'
            );
        }

        foreach ([
            'primary_color',
            'secondary_color',
            'background_color',
        ] as $colorKey) {
            if (
                isset($theme[$colorKey]) &&
                !preg_match('/^#[0-9a-fA-F]{6}$/', $theme[$colorKey])
            ) {
                throw new RuntimeException(
                    "Invalid theme colour: {$colorKey}."
                );
            }
        }

        $sectionKeys = [];
        $positions = [];

        foreach ($result['sections'] as $section) {
            if (
                !is_array($section) ||
                empty($section['section_key']) ||
                empty($section['section_name']) ||
                !isset($section['position']) ||
                !is_int($section['position']) ||
                $section['position'] < 1 ||
                !isset($section['content']) ||
                !is_array($section['content'])
            ) {
                throw new RuntimeException(
                    'Gemini returned an incorrectly structured website section.'
                );
            }

            if (!preg_match(
                '/^[a-z0-9_-]+$/',
                $section['section_key']
            )) {
                throw new RuntimeException(
                    'Gemini returned an invalid section key.'
                );
            }

            if (
                in_array($section['section_key'], $sectionKeys, true) ||
                in_array($section['position'], $positions, true)
            ) {
                throw new RuntimeException(
                    'Gemini returned duplicate section keys or positions.'
                );
            }

            $sectionKeys[] = $section['section_key'];
            $positions[] = $section['position'];
        }

        if (!in_array('hero', $sectionKeys, true)) {
            throw new RuntimeException(
                'Every generated website must contain a hero section.'
            );
        }

        // Run factual validation only after structural validation.
        $result['validation'] = $this->validateGeneratedSections(
            $result['sections'],
            $facts
        );

        return $result;
    }

    /**
     * Save a generated website and its individual sections.
     *
     * A generation containing unsupported claims is saved
     * as needs_review and cannot pass the existing preview
     * controller's completed-status check.
     */
    public function saveGeneration(
        Business $business,
        array $result
    ): WebsiteGeneration {
        return DB::transaction(function () use ($business, $result) {
            $version = (
                $business->websiteGenerations()->max('version') ?? 0
            ) + 1;

            $now = now();

            $validationStatus = (
                $result['validation']['status'] ?? 'needs_review'
            );

            $generationStatus = (
                $validationStatus === 'supported'
            ) ? 'completed' : 'needs_review';

            $generation = $business->websiteGenerations()->create([
                'version' => $version,
                'status' => $generationStatus,
                'generation_prompt' => $this->buildGenerationPrompt(
                    $this->getVerifiedBusinessFacts($business)
                ),
                'design_config' => $result['website'],
                'generated_html' => null,
                'started_at' => $now,
                'completed_at' => $now,
            ]);

            foreach ($result['sections'] as $section) {
                $sectionStatus = (
                    $section['validation']['status'] ?? 'needs_review'
                ) === 'supported'
                    ? 'generated'
                    : 'needs_review';

               $generation->sections()->create([
    'section_key' => $section['section_key'],
    'section_name' => $section['section_name'],
    'position' => $section['position'],
    'content_data' => $section['content'],
    'validation_data' => $section['validation'] ?? null,
    'html_content' => null,
    'status' => $sectionStatus,
    'is_visible' => true,
]);
            }

            return $generation->load('sections');
        });
    }
}
