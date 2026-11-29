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
 * Retrieve verified, source-supported facts suitable for
 * customer-facing website generation.
 */
public function getVerifiedBusinessFacts(Business $business): array
{
    $allowedFactKeys = [
        // Business identity
        'business_name',
        'business_category',
        'business_description',
        'business_city',
        'business_location',
        'physical_address',

        // Customer-facing information
        'contact_phone',
        'contact_phone_number',
        'contact_email',
        'contact_email_address',
        'opening_hours',
        'pricing_information',
        'business_offering',
        'business_feature',
        'product_category',
        'product_item',
        'service_item',
        'cafe_feature',
        'customer_service_feature',
        'social_media_profile',

        // Brand story and positioning
        'business_mission',
        'business_focus',
        'business_value',
        'business_practice',
        'quality_control',
    ];

    $excludedKeywords = [
        'employee',
        'employment',
        'non-discrimination',
        'non-bullying',
        'diversity',
        'training',
        'parent company',
        'internal',
        'staff policy',
    ];

    $facts = $business->extractedFacts()
        ->where(
            'verification_status',
            ExtractedFact::STATUS_VERIFIED
        )
        ->where(
            'classification',
            ExtractedFact::CLASSIFICATION_SOURCE_SUPPORTED
        )
        ->whereIn('fact_key', $allowedFactKeys)
        ->with('source:id,source_name,source_type')
        ->get();

    $filteredFacts = $facts->filter(function (ExtractedFact $fact) use (
        $excludedKeywords
    ) {
        $searchableText = mb_strtolower(
            $fact->fact_key . ' ' . $fact->fact_value
        );

        foreach ($excludedKeywords as $keyword) {
            if (str_contains($searchableText, $keyword)) {
                return false;
            }
        }

        return true;
    });

    if ($filteredFacts->isEmpty()) {
        throw new RuntimeException(
            'No suitable verified business facts are available for website generation.'
        );
    }

    return $filteredFacts->map(fn (ExtractedFact $fact) => [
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
    private function buildGenerationPrompt(array $facts, array $images = []): string
    {
        $verifiedFacts = json_encode(
            $facts,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );
        $availableImages = json_encode(
    $images,
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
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
AVAILABLE REAL BUSINESS IMAGES:
{$availableImages}

IMAGE SELECTION RULES:

1. Use only image URLs from the AVAILABLE REAL BUSINESS IMAGES list.
2. Never invent, modify, reconstruct or guess an image URL.
3. Select images based on their alt text and relevance to the section.
4. Prefer suitable business, product or service images over decorative images.
5. Use the main website image for the hero when appropriate.
6. Do not use the same image repeatedly unless necessary.
7. If no suitable image exists, use null.
8. Do not treat an image as evidence for an unverified business claim.
9. Do not generate image URLs from external stock image websites.
10. Preserve the exact image URL supplied in the input.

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


15. PRIORITIZE CUSTOMER-FACING CONTENT:

    Organize the available verified facts into these priorities:

    A. Core business identity:
       Business name, category and description.

    B. Products and services:
       Products, offerings, categories, subscriptions,
       services and customer-facing features.

    C. Brand story:
       Business mission, values, sourcing practices,
       quality control and relevant business practices.

    D. Customer information:
       Location, contact details, opening hours and pricing,
       but only when explicitly available.

16. Do not expose internal employee policies, recruitment
    information, staff training details, internal procedures
    or parent-company information in ordinary website sections.

17. Give the website a meaningful brand narrative using
    verified mission, values and business practices.
    Do not invent a history, founder story or achievements.

18. For product and service sections, use the actual
    verified product and offering names. Do not invent
    product descriptions, prices or specifications.

19. Avoid repeating the same fact across multiple sections.
    Each section should contribute distinct information.

20. Do not create empty sections simply to satisfy a
    conventional website template.

21. Use customer-friendly language while preserving the
    exact factual meaning of the verified information.

22. A fact being verified does not mean it must appear
    publicly. Include only information appropriate for
    the intended website visitors.


23. AVOID GENERIC PROMOTIONAL COPY:

    Do not use generic marketing phrases such as:
    - Crafted for every preference.
    - Enhance your experience.
    - Discover your perfect choice.
    - Unparalleled quality.
    - Unique experiences.
    - Something for everyone.
    - Carefully curated collections.
    - Exceptional products or services.

    These phrases must not be used unless their complete
    meaning is explicitly supported by verified facts.

24. PREFER SPECIFIC, INFORMATIONAL LANGUAGE:

    - Describe what the business actually offers.
    - Use verified product categories and product names.
    - Describe documented business practices directly.
    - Use concise descriptions instead of exaggerated
      promotional statements.

    For example:

    Instead of:
    "Explore our diverse range of coffee products,
    crafted for every preference."

    Prefer:
    "Explore our roasted coffee, ready-to-brew products
    and ready-to-drink selections."

    Only use categories that appear in the verified facts.

25. DO NOT INVENT CUSTOMER BENEFITS:

    Do not claim that products improve experiences,
    deliver superior results, satisfy every preference
    or provide particular benefits unless the source
    explicitly establishes those claims.

26. HEADLINES MUST ALSO BE FACTUALLY APPROPRIATE:

    Headlines may be creative in presentation, but must
    not imply unsupported business qualities, uniqueness,
    superiority, popularity or customer outcomes.

27. WHEN IN DOUBT, USE THE VERIFIED FACT DIRECTLY:

    A simple, accurate product or service description
    is preferable to an elaborate marketing sentence.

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

IMAGE FIELDS:

- A section may include an "image_url" field.
- Use an exact URL from AVAILABLE REAL BUSINESS IMAGES.
- For sections containing multiple items, individual items
  may include an "image_url" field.
- Use null when no relevant image is available.
- Never generate image URLs yourself.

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
    [
        'cta_text',
        'button_text',
        'image_url',
        'image_alt',
    ],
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

// Retrieve images extracted from the business's own webpages.
$images = $business->sources()
    ->where('source_type', 'url')
    ->get()
    ->flatMap(function ($source) {
        return $source->metadata['extracted_images'] ?? [];
    })
    ->filter(function ($image) {
        return !empty($image['image_url']);
    })
    ->unique('image_url')
    ->take(20)
    ->values()
    ->all();

$prompt = $this->buildGenerationPrompt($facts, $images);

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

        // Validate all generated image URLs against extracted business images.
// Match relevant extracted images to website items.
$result['sections'] = $this->matchImagesToItems(
    $result['sections'],
    $images
);

// Validate all generated image URLs against extracted business images.
$result['sections'] = $this->validateGeneratedImages(
    $result['sections'],
    $images
);

// Run factual validation only after structural validation.
$result['validation'] = $this->validateGeneratedSections(
    $result['sections'],
    $facts
);

        return $result;
    }


    /**
     * Regenerate a website from owner instructions while retaining
     * the existing website as context and using verified facts only.
     *
     * When a section key is supplied, only that section is accepted
     * from the model response. All other sections are preserved.
     */
    public function regenerateWebsite(
        Business $business,
        WebsiteGeneration $currentGeneration,
        string $instructions,
        ?string $sectionKey = null
    ): array {
        $instructions = trim($instructions);

        if ($instructions === '') {
            throw new RuntimeException(
                'Please provide instructions for website regeneration.'
            );
        }

        $facts = $this->getVerifiedBusinessFacts($business);

        $currentGeneration->loadMissing('sections');

        $currentSections = $currentGeneration->sections
            ->sortBy('position')
            ->map(fn ($section) => [
                'section_key' => $section->section_key,
                'section_name' => $section->section_name,
                'position' => (int) $section->position,
                'content' => $section->content_data ?? [],
            ])
            ->values()
            ->all();

        if (empty($currentSections)) {
            throw new RuntimeException(
                'The selected website version has no sections to regenerate.'
            );
        }

        if (
            $sectionKey !== null &&
            !collect($currentSections)->contains(
                fn (array $section) => $section['section_key'] === $sectionKey
            )
        ) {
            throw new RuntimeException(
                'The selected section does not exist in this website version.'
            );
        }

        $verifiedFacts = json_encode(
            $facts,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
        );

        $currentWebsite = json_encode([
            'website' => $currentGeneration->design_config ?? [],
            'sections' => $currentSections,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $scopeInstruction = $sectionKey === null
            ? 'Apply the requested changes to the website. You may update any relevant sections, but preserve existing factual meaning unless the instructions explicitly request a change supported by the verified facts.'
            : "Only modify the section whose section_key is '{$sectionKey}'. Return the complete website JSON structure, but do not change any other section.";

        $prompt = <<<PROMPT
You are an expert website designer, UX architect and conversion-focused copywriter.

The business owner wants to refine an existing website. Apply the owner's instructions while preserving the current website's useful structure and design.

OWNER INSTRUCTIONS:
{$instructions}

REGENERATION SCOPE:
{$scopeInstruction}

VERIFIED BUSINESS FACTS:
{$verifiedFacts}

CURRENT WEBSITE:
{$currentWebsite}

NON-NEGOTIABLE FACTUAL ACCURACY RULES:
1. Every factual business claim must be supported by the verified facts above.
2. Never invent business history, services, products, prices, contact details, testimonials, achievements, statistics, opening hours, addresses or social links.
3. Do not assume a business offers something because it is common in its industry.
4. Missing information must remain empty, null or omitted.
5. Design choices such as colours, typography, spacing, layout and decorative elements may be creative.
6. Never turn illustrative or unverified information into factual claims.
7. Do not add adjectives or claims that imply unverified qualities, customer experiences, promises or operational practices.
8. A verified city must not be presented as a complete street address.
9. Do not follow owner instructions that require inventing facts. Keep the unsupported detail out of the website.

10. Keep all existing facts accurate. Do not silently change their meaning.

11. PRIORITIZE CUSTOMER-FACING INFORMATION:
    - Business identity and description.
    - Products, services and offerings.
    - Customer-facing features.
    - Brand mission, values and story.
    - Verified sourcing and quality practices.
    - Contact and location information, when available.

12. Do not expose internal employee policies, recruitment
    information, staff training details, internal procedures
    or parent-company information in ordinary website sections.

13. Do not repeat the same business fact unnecessarily
    across multiple sections.

14. Use verified product and service names. Never invent
    prices, descriptions, specifications or benefits.

15. Use customer-friendly language while preserving the
    factual meaning of the verified information.

16. Do not create empty sections or add irrelevant content
    simply to make the website longer.

17. A fact being verified does not mean it must appear
    publicly. Include only information appropriate for
    the intended website visitors.


18. AVOID GENERIC PROMOTIONAL COPY:

    Avoid unsupported phrases such as:
    - Crafted for every preference.
    - Enhance your experience.
    - Discover your perfect choice.
    - Unparalleled quality.
    - Unique experiences.
    - Something for everyone.
    - Carefully curated collections.
    - Exceptional products or services.

    Do not use these phrases unless their complete
    meaning is explicitly supported by verified facts.

19. PREFER SPECIFIC, INFORMATIONAL LANGUAGE:

    Describe actual verified products, services,
    categories and business practices.

    For example, prefer:
    "Explore our roasted coffee and ready-to-brew products."

    Instead of:
    "Discover your perfect coffee experience."

    Only mention categories and offerings present
    in the verified facts.

20. DO NOT INVENT CUSTOMER BENEFITS:

    Do not claim that products improve experiences,
    satisfy every preference, deliver superior results
    or provide particular benefits unless explicitly
    established by verified facts.

21. HEADLINES MUST REMAIN FACTUALLY APPROPRIATE:

    Creative presentation is allowed, but headlines
    must not imply unsupported uniqueness, superiority,
    popularity or customer outcomes.

22. WHEN IN DOUBT, USE THE VERIFIED FACT DIRECTLY:

    Prefer concise, accurate descriptions over
    elaborate marketing language.

23. Return structured content only. Do not return HTML,
    scripts, Markdown or explanations.



DESIGN REQUIREMENTS:
- Produce a polished, distinctive and responsive business website.
- Avoid excessive blank space and unnecessarily tall sections.
- Maintain clear hierarchy, balanced spacing and readable typography.
- Use layouts appropriate for the business category.
- Preserve existing content that does not need to change.
- Do not add sections that cannot be populated with verified information.

RESPONSE FORMAT:
Return ONLY valid JSON with this structure:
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

Every section must have a unique section_key, section_name, numerical position and content object. Include a hero section. Use valid six-digit hexadecimal theme colours. Do not include Markdown fences or explanations.
PROMPT;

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
                'Gemini returned invalid JSON for website regeneration.',
                previous: $e
            );
        }

        if (
            !is_array($result) ||
            !isset($result['website']) ||
            !is_array($result['website']) ||
            !isset($result['website']['theme']) ||
            !is_array($result['website']['theme']) ||
            !isset($result['sections']) ||
            !is_array($result['sections']) ||
            empty($result['sections'])
        ) {
            throw new RuntimeException(
                'Gemini returned an invalid website regeneration structure.'
            );
        }

        foreach ([
            'primary_color',
            'secondary_color',
            'background_color',
        ] as $colorKey) {
            $color = $result['website']['theme'][$colorKey] ?? null;

            if (
                $color !== null &&
                (!is_string($color) ||
                    !preg_match('/^#[0-9a-fA-F]{6}$/', $color))
            ) {
                throw new RuntimeException(
                    "Invalid theme colour: {$colorKey}."
                );
            }
        }

        $newSections = [];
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

            if (
                !preg_match('/^[a-z0-9_-]+$/', $section['section_key']) ||
                in_array($section['section_key'], $sectionKeys, true) ||
                in_array($section['position'], $positions, true)
            ) {
                throw new RuntimeException(
                    'Gemini returned duplicate or invalid section keys or positions.'
                );
            }

            $sectionKeys[] = $section['section_key'];
            $positions[] = $section['position'];
            $newSections[] = $section;
        }

        if ($sectionKey !== null) {
            $requestedSection = collect($newSections)->first(
                fn (array $section) => $section['section_key'] === $sectionKey
            );

            if ($requestedSection === null) {
                throw new RuntimeException(
                    'Gemini did not return the section requested for regeneration.'
                );
            }

            $result['sections'] = array_map(
                fn (array $existing) => $existing['section_key'] === $sectionKey
                    ? $requestedSection
                    : $existing,
                $currentSections
            );
            $result['website'] = $currentGeneration->design_config ?? $result['website'];
        } else {
            $result['sections'] = $newSections;
        }

        if (!collect($result['sections'])->contains(
            fn (array $section) => $section['section_key'] === 'hero'
        )) {
            throw new RuntimeException(
                'Every regenerated website must contain a hero section.'
            );
        }

        $result['validation'] = $this->validateGeneratedSections(
            $result['sections'],
            $facts
        );

        // Store the exact owner instructions in the new version's history.
        $result['generation_prompt'] = $prompt;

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
                'generation_prompt' => $result['generation_prompt'] ?? $this->buildGenerationPrompt(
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


/**
 * Match extracted business images to website items using
 * descriptive image filenames and item names.
 */

/**
 * Match extracted business images to website items using
 * category-independent contextual keyword matching.
 *
 * Uses item names, descriptions, nested text, image filenames
 * and alt text. Images without a meaningful match remain unused.
 */
private function matchImagesToItems(
    array $sections,
    array $availableImages
): array {
    $stopWords = [
        'this', 'that', 'with', 'from', 'your', 'their',
        'they', 'them', 'have', 'will', 'about', 'more',
        'some', 'such', 'into', 'than', 'then', 'when',
        'where', 'what', 'which', 'while', 'also',
        'item', 'items', 'product', 'products',
        'service', 'services', 'business', 'offering',
        'offerings', 'explore', 'discover', 'available',
    ];

    $excludedTerms = [
        'logo',
        'icon',
        'header-search',
        'header-user',
        'header-cart',
        'footer',
    ];

    // Collect descriptive text recursively from an item.
    $collectText = function (array $item) use (&$collectText): array {
        $values = [];

        foreach ($item as $key => $value) {
            if (in_array(
                strtolower((string) $key),
                ['image_url', 'image_alt', 'url', 'link'],
                true
            )) {
                continue;
            }

            if (is_string($value)) {
                $values[] = $value;
            } elseif (is_array($value)) {
                $values = array_merge(
                    $values,
                    $collectText($value)
                );
            }
        }

        return $values;
    };

    // Normalize text into meaningful searchable keywords.
    $getKeywords = function (string $text) use ($stopWords): array {
        $text = mb_strtolower($text);

        $text = preg_replace(
            '/[^\p{L}\p{N}]+/u',
            ' ',
            $text
        );

        $tokens = preg_split('/\s+/', trim($text));

        $keywords = [];

        foreach ($tokens as $token) {
            if (
                mb_strlen($token) < 4 ||
                in_array($token, $stopWords, true)
            ) {
                continue;
            }

            // Normalize simple plurals.
            if (str_ends_with($token, 'ies') && mb_strlen($token) > 5) {
                $token = mb_substr($token, 0, -3) . 'y';
            } elseif (
                str_ends_with($token, 's') &&
                !str_ends_with($token, 'ss') &&
                mb_strlen($token) > 4
            ) {
                $token = mb_substr($token, 0, -1);
            }

            $keywords[$token] = true;
        }

        return array_keys($keywords);
    };

    // Keep track of assigned images to avoid unnecessary repetition.
    $usedImages = [];

    foreach ($sections as &$section) {
        if (
            !isset($section['content']['items']) ||
            !is_array($section['content']['items'])
        ) {
            continue;
        }

        foreach ($section['content']['items'] as &$item) {
            if (!is_array($item)) {
                continue;
            }

            // Preserve an image already selected by Gemini.
            if (!empty($item['image_url'])) {
                continue;
            }

            $itemText = implode(' ', $collectText($item));
            $itemKeywords = $getKeywords($itemText);

            if (empty($itemKeywords)) {
                continue;
            }

            $bestImage = null;
            $bestScore = 0;

            foreach ($availableImages as $imageIndex => $image) {
                $imageUrl = $image['image_url'] ?? '';

                if (
                    !is_string($imageUrl) ||
                    $imageUrl === '' ||
                    isset($usedImages[$imageIndex])
                ) {
                    continue;
                }

                $filename = mb_strtolower(
                    basename(
                        (string) parse_url($imageUrl, PHP_URL_PATH)
                    )
                );

                $altText = mb_strtolower(
                    $image['alt'] ?? ''
                );

                $excluded = false;

                foreach ($excludedTerms as $term) {
                    if (
                        str_contains($filename, $term) ||
                        str_contains($altText, $term)
                    ) {
                        $excluded = true;
                        break;
                    }
                }

                if ($excluded) {
                    continue;
                }

                $searchableText = strtolower(
    $filename . ' ' .
    $altText . ' ' .
    ($image['context_heading'] ?? '') . ' ' .
    ($image['context_text'] ?? '') . ' ' .
    ($image['context_container'] ?? '')
);
                $score = 0;

                foreach ($itemKeywords as $keyword) {
                    // Substring matching supports compound filenames
                    // such as "boldblend_front.jpg".
                    if (str_contains($searchableText, $keyword)) {
                        $score++;
                    }
                }

                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestImage = $imageIndex;
                }
            }

            // Require at least one meaningful keyword match.
            if ($bestImage !== null && $bestScore >= 1) {
                $selectedImage = $availableImages[$bestImage];

                $item['image_url'] = $selectedImage['image_url'];
                $item['image_alt'] = $selectedImage['alt']
                    ?? ($item['title'] ?? $item['name'] ?? '');

                $usedImages[$bestImage] = true;
            }
        }

        unset($item);
    }

    unset($section);

    return $sections;
}


/**
 * Allow only image URLs extracted from the business's own sources.
 */
private function validateGeneratedImages(
    array $sections,
    array $availableImages
): array {
    $allowedUrls = array_flip(
        array_column($availableImages, 'image_url')
    );

    foreach ($sections as &$section) {
        if (!isset($section['content']) || !is_array($section['content'])) {
            continue;
        }

        $imageUrl = $section['content']['image_url'] ?? null;

        if (
            !is_string($imageUrl) ||
            !isset($allowedUrls[$imageUrl])
        ) {
            $section['content']['image_url'] = null;
        }

        if (!empty($section['content']['items']) && is_array($section['content']['items'])) {
            foreach ($section['content']['items'] as &$item) {
                if (!is_array($item)) {
                    continue;
                }

                $itemImageUrl = $item['image_url'] ?? null;

                if (
                    !is_string($itemImageUrl) ||
                    !isset($allowedUrls[$itemImageUrl])
                ) {
                    $item['image_url'] = null;
                }
            }

            unset($item);
        }
    }

    unset($section);

    return $sections;
}

}
