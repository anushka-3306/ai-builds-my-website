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
        private GeminiService $gemini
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

        return $result;
    }

    /**
     * Save a generated website and its individual sections.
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

            $generation = $business->websiteGenerations()->create([
                'version' => $version,
                'status' => 'completed',
                'generation_prompt' => $this->buildGenerationPrompt(
                    $this->getVerifiedBusinessFacts($business)
                ),
                'design_config' => $result['website'],
                'generated_html' => null,
                'started_at' => $now,
                'completed_at' => $now,
            ]);

            foreach ($result['sections'] as $section) {
                $generation->sections()->create([
                    'section_key' => $section['section_key'],
                    'section_name' => $section['section_name'],
                    'position' => $section['position'],
                    'content_data' => $section['content'],
                    'html_content' => null,
                    'status' => 'generated',
                    'is_visible' => true,
                ]);
            }

            return $generation->load('sections');
        });
    }
}
