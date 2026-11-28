<?php

namespace App\Services;
use RuntimeException;
use App\Models\WebsiteGeneration;
use Illuminate\Support\Facades\DB;

class WebsiteHtmlRenderer
{
    /**
     * Render a complete website from its saved sections.
     */
    public function render(WebsiteGeneration $generation): string
    {
        $generation->loadMissing('sections');

        $config = $generation->design_config ?? [];
        $theme = $config['theme'] ?? [];
        $title = $config['title'] ?? 'Business Website';

        $sections = $generation->sections
            ->where('is_visible', true)
            ->sortBy('position');

        $html = '';
        $navigationHtml = '';

        foreach ($sections as $section) {
            $key = $section->section_key;

            // Generate navigation dynamically.
            $label = $key === 'hero'
                ? 'Home'
                : $section->section_name;

            $navigationHtml .= '<a href="#' . e($key) . '">'
                . e($label)
                . '</a>';

            // Render each section independently.
            $html .= $this->renderSection(
                $key,
                $section->section_name,
                $section->content_data ?? []
            );
        }

        return $this->renderDocument(
            $title,
            $theme,
            $html,
            $navigationHtml
        );
    }

    /**
     * Render an individual website section.
     *
     * Hero sections receive a dedicated layout.
     * All other sections use a reusable layout.
     */
    private function renderSection(
        string $key,
        string $name,
        array $content
    ): string {
        $headline = e($content['headline'] ?? $name);
        $description = e($content['description'] ?? '');

        $sectionClass = $key === 'hero'
            ? 'website-section hero'
            : 'website-section';

        $html = '<section id="' . e($key)
            . '" class="' . $sectionClass . '">';

        if ($key === 'hero') {
            $html .= '<div class="hero-content">';

            $html .= '<p class="eyebrow">WELCOME</p>';

            $html .= '<h1>' . $headline . '</h1>';

            if ($description !== '') {
                $html .= '<p class="hero-description">'
                    . $description
                    . '</p>';
            }

            $html .= '</div>';
        } else {
            $html .= '<div class="section-content">';

            $html .= '<h2>' . $headline . '</h2>';

            if ($description !== '') {
                $html .= '<p>' . $description . '</p>';
            }

            // Reusable item cards for any section.
            $items = $content['items'] ?? [];

            if (is_array($items) && !empty($items)) {
                $html .= $this->renderItemCards($items);
            }

            $html .= '</div>';
        }

        $html .= '</section>';

        return $html;
    }

    /**
     * Render reusable cards for any section containing items.
     *
     * Examples:
     * - Cafe offerings
     * - Law firm practice areas
     * - Company services
     * - Consultancy expertise
     * - Portfolio projects
     */
    private function renderItemCards(array $items): string
    {
        $html = '<div class="offering-grid">';

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }

            // Support both new and older data formats.
            $title = e($item['title'] ?? $item['name'] ?? '');

            if ($title === '') {
                continue;
            }

            $description = e($item['description'] ?? '');

            $html .= '<div class="offering-card">';

            $html .= '<h3>' . $title . '</h3>';

            if ($description !== '') {
                $html .= '<p>' . $description . '</p>';
            }

            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }

    /**
     * Wrap sections in a complete responsive HTML document.
     */
    private function renderDocument(
        string $title,
        array $theme,
        string $sectionsHtml,
        string $navigationHtml
    ): string {
        $title = e($title);

        $primary = $this->safeColor(
            $theme['primary_color'] ?? '#3B5948'
        );

        $secondary = $this->safeColor(
            $theme['secondary_color'] ?? '#F0EAD6'
        );

        $background = $this->safeColor(
            $theme['background_color'] ?? '#FFFFFF'
        );

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description"
          content="{$title} - Official business website">

    <title>{$title}</title>

    <style>
        :root {
            --primary: {$primary};
            --secondary: {$secondary};
            --background: {$background};
            --text: #252525;
            --muted: #686868;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 90px;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: var(--background);
            color: var(--text);
            line-height: 1.7;
        }

        /* Navigation */

        .site-header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #eeeeee;
            padding: 18px 8%;
        }

        .nav-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
        }

        .brand {
            color: var(--primary);
            font-size: 23px;
            font-weight: 750;
            letter-spacing: -0.7px;
        }

        .main-nav {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 30px;
        }

        .main-nav a {
            text-decoration: none;
            color: var(--text);
            font-size: 14px;
            font-weight: 600;
            transition: color 0.2s ease;
        }

        .main-nav a:hover {
            color: var(--primary);
        }

        /* General section layout */

        .website-section {
            padding: 90px 8%;
        }

        .section-content {
            max-width: 1050px;
            margin: auto;
        }

        .section-content > p {
            max-width: 760px;
            font-size: 17px;
            color: var(--muted);
        }

        /* Hero */

        .hero {
            min-height: 580px;
            display: flex;
            align-items: center;
            background: linear-gradient(
                120deg,
                var(--secondary),
                var(--background)
            );
        }

        .hero-content {
            max-width: 850px;
        }

        .eyebrow {
            color: var(--primary);
            font-weight: 700;
            letter-spacing: 3px;
            font-size: 12px;
            margin-bottom: 20px;
        }

        h1 {
            font-size: clamp(42px, 6vw, 76px);
            line-height: 1.12;
            letter-spacing: -2px;
            color: var(--primary);
            margin-bottom: 24px;
        }

        h2 {
            font-size: clamp(30px, 4vw, 44px);
            color: var(--primary);
            margin-bottom: 22px;
            letter-spacing: -1px;
        }

        h3 {
            overflow-wrap: anywhere;
        }

        .hero-description {
            font-size: 19px;
            max-width: 650px;
            color: var(--muted);
        }

        /* Alternating section backgrounds */

        main > .website-section:nth-of-type(even) {
            background: var(--secondary);
        }

        /* Reusable item cards */

        .offering-grid {
            display: grid;
            grid-template-columns:
                repeat(auto-fit, minmax(220px, 1fr));
            gap: 24px;
            margin-top: 35px;
        }

        .offering-card {
            background: #ffffff;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease,
                        box-shadow 0.2s ease;
        }

        .offering-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 35px rgba(0, 0, 0, 0.09);
        }

        .offering-card h3 {
            color: var(--primary);
            font-size: 21px;
        }

        .offering-card p {
            color: var(--muted);
            margin-top: 10px;
        }

        /* Footer */

        .site-footer {
            background: var(--primary);
            color: #ffffff;
            text-align: center;
            padding: 35px 8%;
        }

        /* Responsive layout */

        @media (max-width: 768px) {
            .website-section {
                padding: 65px 7%;
            }

            .hero {
                min-height: 460px;
            }

            .site-header {
                padding: 16px 7%;
            }

            .nav-container {
                align-items: flex-start;
                flex-direction: column;
            }

            .main-nav {
                gap: 16px;
            }
        }

        @media (max-width: 480px) {
            .main-nav {
                gap: 12px;
            }

            .main-nav a {
                font-size: 13px;
            }

            h1 {
                letter-spacing: -1px;
            }

            .offering-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <header class="site-header">
        <div class="nav-container">

            <div class="brand">{$title}</div>

            <nav class="main-nav">
                {$navigationHtml}
            </nav>

        </div>
    </header>

    <main>
        {$sectionsHtml}
    </main>

    <footer class="site-footer">
        <p>&copy; {$title}. All rights reserved.</p>
    </footer>

</body>
</html>
HTML;
    }

    /**
     * Allow only valid hexadecimal theme colours.
     */
    private function safeColor(string $color): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color)
            ? $color
            : '#3B5948';
    }

    
/**
 * Render and persist an approved website and its sections.
 *
 * Only completed generations containing approved sections
 * may be rendered.
 */
public function renderAndSave(
    WebsiteGeneration $generation
): WebsiteGeneration {
    // A generation must pass website-wide factual validation.
    if ($generation->status !== 'completed') {
        throw new RuntimeException(
            'Cannot render a website that has not passed factual validation.'
        );
    }

    $generation->load('sections');

    if ($generation->sections->isEmpty()) {
        throw new RuntimeException(
            'Cannot render a website without sections.'
        );
    }

    // Every section must have passed validation previously.
    // "rendered" is also accepted to allow safe re-rendering.
    $invalidSections = $generation->sections->contains(
        fn ($section) => !in_array(
            $section->status,
            ['generated', 'rendered'],
            true
        )
    );

    if ($invalidSections) {
        throw new RuntimeException(
            'Cannot render a website containing sections that require factual review.'
        );
    }

    $completeHtml = $this->render($generation);

    DB::transaction(function () use (
        $generation,
        $completeHtml
    ) {
        $generation->update([
            'generated_html' => $completeHtml,
        ]);

        foreach ($generation->sections as $section) {
            $sectionHtml = $this->renderSection(
                $section->section_key,
                $section->section_name,
                $section->content_data ?? []
            );

            $section->update([
                'html_content' => $sectionHtml,
                'status' => 'rendered',
            ]);
        }
    });

    return $generation->fresh()->load('sections');
}

}
