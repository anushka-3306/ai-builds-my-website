<?php

namespace App\Services;

use App\Models\WebsiteGeneration;
use Illuminate\Support\Facades\DB;
use RuntimeException;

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
            ->sortBy('position')
            ->values();

        $hasContact = $sections->contains(
            fn ($section) => $section->section_key === 'contact'
        );

        $sectionsHtml = '';
        $navigationHtml = '';

        foreach ($sections as $section) {
            $key = (string) $section->section_key;
            $label = $key === 'hero' ? 'Home' : $section->section_name;

            $navigationHtml .= '<a href="#' . e($key) . '">'
                . e($label)
                . '</a>';

            $sectionsHtml .= $this->renderSection(
                $key,
                (string) $section->section_name,
                $section->content_data ?? [],
                $hasContact
            );
        }

        return $this->renderDocument(
            (string) $title,
            $theme,
            $sectionsHtml,
            $navigationHtml
        );
    }

/**
 * Render an image only when its URL is a valid HTTP(S) URL.
 */
private function renderImage(
    mixed $imageUrl,
    string $alt = '',
    string $class = ''
): string {
    if (!is_string($imageUrl) || trim($imageUrl) === '') {
        return '';
    }

    $parts = parse_url($imageUrl);

    if (
        !is_array($parts) ||
        !isset($parts['scheme'], $parts['host']) ||
        !in_array(strtolower($parts['scheme']), ['http', 'https'], true) ||
        isset($parts['user']) ||
        isset($parts['pass'])
    ) {
        return '';
    }

    $url = e($imageUrl);
    $safeAlt = e($alt);
    $safeClass = e($class);

    return '<img src="' . $url . '" alt="' . $safeAlt .
        '" class="' . $safeClass .
        '" loading="lazy" decoding="async">';
}

    /**
     * Render an individual section using a layout appropriate
     * to the available content. No business facts are added here.
     */
    private function renderSection(
        string $key,
        string $name,
        array $content,
        bool $hasContact
    ): string {
        $headline = e($content['headline'] ?? $name);
        $description = e($content['description'] ?? '');
        $eyebrow = e($content['eyebrow'] ?? $name);
        $items = $content['items'] ?? [];

        $hasItems = is_array($items) && count($items) > 0;
        $isHero = $key === 'hero';

        $classes = $isHero
            ? 'website-section hero reveal-section'
            : 'website-section reveal-section' . ($hasItems ? ' has-cards' : ' text-section');

        $html = '<section id="' . e($key) . '" class="' . $classes . '">';

        if ($isHero) {
            $html .= '<div class="hero-inner">';
            $html .= '<div class="hero-copy">';

            if (!empty($content['eyebrow'])) {
                $html .= '<p class="eyebrow">' . $eyebrow . '</p>';
            }

            $html .= '<h1>' . $headline . '</h1>';

            if ($description !== '') {
                $html .= '<p class="hero-description">'
                    . $description
                    . '</p>';
            }

            if (!empty($content['cta_text']) && $hasContact) {
                $html .= '<a class="button button-primary" href="#contact">'
                    . e($content['cta_text'])
                    . '</a>';
            }

            $html .= '</div>';
            if (!empty($content['image_url'])) {
    $html .= '<div class="hero-image-wrap">';
    $html .= $this->renderImage(
        $content['image_url'],
        $content['image_alt'] ?? $headline,
        'hero-image'
    );
    $html .= '</div>';
} else {
    $html .= '<div class="hero-decoration" aria-hidden="true">';
    $html .= '<span class="decoration-orbit orbit-one"></span>';
    $html .= '<span class="decoration-orbit orbit-two"></span>';
    $html .= '<span class="decoration-core"></span>';
    $html .= '</div>';
}
            $html .= '</div>';
        } else {
            $html .= '<div class="section-inner">';

            $html .= '<div class="section-heading">';
            $html .= '<p class="section-kicker">' . $eyebrow . '</p>';
            $html .= '<h2>' . $headline . '</h2>';

            if ($description !== '') {
                $html .= '<p class="section-description">'
                    . $description
                    . '</p>';
            }

            $html .= '</div>';

            if ($hasItems) {
                $html .= $this->renderItemCards($items);
            }

            if (!empty($content['cta_text']) && $hasContact) {
                $html .= '<div class="section-action">';
                $html .= '<a class="button button-secondary" href="#contact">'
                    . e($content['cta_text'])
                    . '</a>';
                $html .= '</div>';
            }

            $html .= '</div>';
        }

        $html .= '</section>';

        return $html;
    }


/**
 * Render reusable cards for sections containing structured items.
 */
private function renderItemCards(array $items): string
{
    $cards = '';

    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $rawTitle = $item['title'] ?? $item['name'] ?? '';
        $title = e($rawTitle);

        if ($title === '') {
            continue;
        }

        $description = e($item['description'] ?? '');

        $cards .= '<article class="content-card reveal-card">';

        $image = $this->renderImage(
            $item['image_url'] ?? null,
            $item['image_alt'] ?? $rawTitle,
            'card-image'
        );

        if ($image !== '') {
            $cards .= '<div class="card-image-wrap">';
            $cards .= $image;
            $cards .= '</div>';
        }

        $cards .= '<div class="card-accent"></div>';
        $cards .= '<h3>' . $title . '</h3>';

        if ($description !== '') {
            $cards .= '<p>' . $description . '</p>';
        }

        $cards .= '</article>';
    }

    if ($cards === '') {
        return '';
    }

    return '<div class="content-grid">' . $cards . '</div>';
}


    /**
     * Wrap sections in a polished, responsive HTML document.
     */
    private function renderDocument(
        string $title,
        array $theme,
        string $sectionsHtml,
        string $navigationHtml
    ): string {
        $safeTitle = e($title);

        $primary = $this->safeColor(
            $theme['primary_color'] ?? '#315B4C'
        );

        $secondary = $this->safeColor(
            $theme['secondary_color'] ?? '#E9E5D8'
        );

        $background = $this->safeColor(
            $theme['background_color'] ?? '#FBFAF7'
        );

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="{$safeTitle} - Official business website">
    <meta name="theme-color" content="{$primary}">
    <title>{$safeTitle}</title>

    <style>
        :root {
            --primary: {$primary};
            --secondary: {$secondary};
            --background: {$background};
            --surface: #ffffff;
            --text: #242923;
            --muted: #68716b;
            --border: rgba(36, 41, 35, 0.10);
            --shadow: 0 14px 40px rgba(28, 39, 31, 0.07);
            --radius: 22px;
            --content-width: 1160px;
            --ease-out: cubic-bezier(.2,.75,.25,1);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 82px;
        }

        body {
            position: relative;
            isolation: isolate;
            background: var(--background);
            color: var(--text);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system,
                BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 16px;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }

        a { color: inherit; }

        .reading-progress {
            position: fixed;
            inset: 0 auto auto 0;
            z-index: 300;
            width: 100%;
            height: 3px;
            background: transparent;
        }
        .reading-progress span {
            display: block;
            width: 0;
            height: 100%;
            background: var(--primary);
            box-shadow: 0 0 12px color-mix(in srgb, var(--primary), transparent 35%);
        }
        .ambient {
            position: fixed;
            z-index: -1;
            width: 340px;
            aspect-ratio: 1;
            border-radius: 50%;
            pointer-events: none;
            filter: blur(75px);
            opacity: .13;
        }
        .ambient-one { top: 18%; right: -180px; background: var(--primary); }
        .ambient-two { bottom: 8%; left: -210px; background: #d5a66b; }

        .site-header {
            position: sticky;
            top: 0;
            z-index: 100;
            width: 100%;
            background: rgba(251, 250, 247, 0.90);
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .nav-container {
            width: min(var(--content-width), 100% - 64px);
            min-height: 70px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 28px;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            color: var(--primary);
            font-size: 20px;
            font-weight: 800;
            letter-spacing: -0.7px;
            line-height: 1.2;
            overflow-wrap: anywhere;
            text-decoration: none;
        }
        .brand-mark {
            width: 12px;
            height: 12px;
            flex: 0 0 12px;
            border-radius: 4px 9px 4px 9px;
            background: var(--primary);
            transform: rotate(-12deg);
            box-shadow: 0 0 0 5px color-mix(in srgb, var(--primary), transparent 90%);
        }

        .main-nav {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 8px 25px;
        }

        .main-nav a {
            color: var(--muted);
            font-size: 13px;
            font-weight: 650;
            text-decoration: none;
            transition: color 180ms ease;
        }

        .main-nav a:hover,
        .main-nav a:focus-visible {
            color: var(--primary);
        }

        .website-section {
            position: relative;
            padding: clamp(42px, 5vw, 64px) 32px;
            overflow: hidden;
            scroll-margin-top: 82px;
        }

        .section-inner {
            width: min(var(--content-width), 100%);
            margin: 0 auto;
        }

        .text-section .section-inner {
            max-width: 900px;
        }

        .section-heading {
            max-width: 760px;
            margin-bottom: 22px;
        }

        .section-kicker,
        .eyebrow {
            color: var(--primary);
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2.2px;
            line-height: 1.4;
            margin-bottom: 10px;
            text-transform: uppercase;
        }

        h1,
        h2,
        h3 {
            overflow-wrap: anywhere;
            text-wrap: balance;
        }

        h1 {
            max-width: 850px;
            color: var(--primary);
            font-size: clamp(40px, 6vw, 72px);
            font-weight: 800;
            letter-spacing: -2.8px;
            line-height: 1.04;
        }

        h2 {
            color: var(--primary);
            font-size: clamp(29px, 3.7vw, 43px);
            font-weight: 780;
            letter-spacing: -1.5px;
            line-height: 1.12;
        }

        h3 {
            color: var(--primary);
            font-size: 19px;
            font-weight: 750;
            letter-spacing: -0.35px;
            line-height: 1.3;
        }

        .section-description {
            max-width: 720px;
            margin-top: 13px;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.75;
        }

        .hero {
            min-height: clamp(390px, 42vw, 510px);
            display: flex;
            align-items: center;
            padding-top: clamp(58px, 7vw, 86px);
            padding-bottom: clamp(58px, 7vw, 86px);
            background:
                radial-gradient(
                    circle at 83% 45%,
                    rgba(255, 255, 255, 0.72),
                    transparent 27%
                ),
                linear-gradient(
                    115deg,
                    var(--secondary) 0%,
                    var(--background) 100%
                );
        }

        .hero-inner {
            position: relative;
            width: min(var(--content-width), 100%);
            margin: 0 auto;
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(180px, 0.65fr);
            align-items: center;
            gap: 36px;
        }

        .hero-copy {
            position: relative;
            z-index: 2;
        }

        .hero .eyebrow {
            margin-bottom: 17px;
        }

        .hero-description {
            max-width: 650px;
            margin-top: 19px;
            color: var(--muted);
            font-size: clamp(16px, 1.6vw, 19px);
            line-height: 1.75;
        }
        .hero-image-wrap {
    position: relative;
    width: 100%;
    max-width: 360px;
    aspect-ratio: 4 / 3;
    justify-self: center;
    overflow: hidden;
    border-radius: 24px;
    background: var(--secondary);
    box-shadow: 0 24px 55px rgba(30, 55, 42, 0.16);
}

.hero-image {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
}
        .hero-decoration {
            position: relative;
            width: min(100%, 330px);
            aspect-ratio: 1;
            justify-self: center;
            border-radius: 50%;
            background:
                radial-gradient(circle at 50% 50%, rgba(255,255,255,.9) 0 17%, transparent 18%),
                radial-gradient(circle, rgba(255,255,255,.72) 0 25%, rgba(255,255,255,.25) 26% 48%, rgba(255,255,255,.10) 49% 68%, transparent 69%);
            filter: drop-shadow(0 24px 35px rgba(30,55,42,.08));
            animation: float-art 8s ease-in-out infinite;
        }

        .decoration-orbit {
            position: absolute;
            inset: 13%;
            border: 1px solid rgba(49, 91, 76, 0.20);
            border-radius: 50%;
            transform: rotate(-28deg) scaleY(0.58);
        }

        .orbit-two {
            transform: rotate(48deg) scaleY(0.58);
        }

        .decoration-core {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 24%;
            aspect-ratio: 1;
            border-radius: 50%;
            background: var(--primary);
            opacity: 0.88;
            transform: translate(-50%, -50%);
            box-shadow: 0 0 0 16px rgba(255, 255, 255, 0.35), 0 0 55px color-mix(in srgb, var(--primary), transparent 70%);
            animation: pulse-core 4s ease-in-out infinite;
        }

        .button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            margin-top: 23px;
            padding: 11px 21px;
            border: 1px solid transparent;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 750;
            text-decoration: none;
            transition: transform 180ms ease, box-shadow 180ms ease,
                background 180ms ease;
        }

        .button:hover {
            transform: translateY(-2px);
        }

        .button-primary {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 8px 20px rgba(20, 45, 34, 0.16);
        }

        .button-primary:hover {
            box-shadow: 0 12px 26px rgba(20, 45, 34, 0.22);
        }

        .button-secondary {
            border-color: var(--primary);
            color: var(--primary);
        }

        .button-secondary:hover {
            background: var(--primary);
            color: #ffffff;
        }

        main > .website-section:nth-of-type(even):not(.hero) {
            background: color-mix(in srgb, var(--secondary), transparent 22%);
        }
        main > .website-section:nth-of-type(odd):not(.hero) {
            background: color-mix(in srgb, var(--background), transparent 8%);
        }

        .content-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit,
                minmax(min(100%, 235px), 1fr)
            );
            gap: 17px;
            margin-top: 25px;
        }

        .content-card {
            position: relative;
            min-width: 0;
            min-height: 158px;
            padding: 25px 25px 23px;
            overflow: hidden;
            border: 1px solid rgba(36, 41, 35, 0.07);
            border-radius: var(--radius);
            background: var(--surface);
            box-shadow: 0 7px 24px rgba(28, 39, 31, 0.045);
            transition: transform 320ms var(--ease-out), box-shadow 320ms ease, border-color 320ms ease;
        }
        .card-image-wrap {
    width: 100%;
    height: 190px;
    margin-bottom: 18px;
    overflow: hidden;
    border-radius: 14px;
    background: var(--secondary);
}

.card-image {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    transition: transform 0.35s ease;
}

.content-card:hover .card-image {
    transform: scale(1.04);
}
        .content-card::after {
            content: '';
            position: absolute;
            width: 110px;
            height: 110px;
            right: -55px;
            bottom: -62px;
            border: 1px solid color-mix(in srgb, var(--primary), transparent 86%);
            border-radius: 50%;
            transition: transform 450ms var(--ease-out);
        }
        .content-card:hover {
            transform: translateY(-7px);
            border-color: color-mix(in srgb, var(--primary), transparent 72%);
            box-shadow: 0 22px 48px rgba(28,39,31,.10);
        }
        .content-card:hover::after { transform: scale(1.65); }

        .card-accent {
            width: 34px;
            height: 4px;
            margin-bottom: 17px;
            border-radius: 99px;
            background: linear-gradient(90deg, var(--primary), color-mix(in srgb, var(--primary), white 42%));
            opacity: 0.82;
        }

        .content-card p {
            margin-top: 9px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
        }

        .section-action {
            margin-top: 6px;
        }

        .site-footer {
            padding: 27px 32px;
            background: var(--primary);
            color: rgba(255, 255, 255, 0.88);
            text-align: center;
            font-size: 13px;
        }

        .reveal-section .section-heading,
        .reveal-section .hero-copy {
            animation: rise-in 850ms var(--ease-out) both;
        }
        .reveal-card {
            animation: rise-in 750ms var(--ease-out) both;
        }
        .content-card:nth-child(2) { animation-delay: 90ms; }
        .content-card:nth-child(3) { animation-delay: 180ms; }
        .content-card:nth-child(4) { animation-delay: 270ms; }
        .content-card:nth-child(n+5) { animation-delay: 320ms; }
        @keyframes rise-in {
            from { opacity: 0; transform: translateY(22px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes float-art {
            0%, 100% { transform: translateY(0) rotate(-3deg); }
            50% { transform: translateY(-13px) rotate(3deg); }
        }
        @keyframes pulse-core {
            0%, 100% { box-shadow: 0 0 0 16px rgba(255,255,255,.35), 0 0 35px color-mix(in srgb, var(--primary), transparent 78%); }
            50% { box-shadow: 0 0 0 25px rgba(255,255,255,.22), 0 0 65px color-mix(in srgb, var(--primary), transparent 62%); }
        }

        @media (max-width: 760px) {
            .nav-container {
                width: min(100% - 36px, var(--content-width));
                min-height: auto;
                padding: 15px 0;
                align-items: flex-start;
                flex-direction: column;
                gap: 13px;
            }

            .main-nav {
                justify-content: flex-start;
                gap: 8px 17px;
            }

            .hero-inner {
                grid-template-columns: minmax(0, 1fr) 150px;
                gap: 12px;
            }

            .hero-decoration {
                width: 150px;
            }

            .website-section {
                padding-right: 22px;
                padding-left: 22px;
            }
        }

        @media (max-width: 540px) {
            .hero-inner {
                grid-template-columns: 1fr;
            }

            .hero-decoration {
                display: none;
            }

            h1 {
                font-size: clamp(38px, 12vw, 54px);
                letter-spacing: -1.8px;
            }

            h2 {
                letter-spacing: -1px;
            }

            .website-section {
                padding-top: 46px;
                padding-bottom: 46px;
            }

            .content-grid {
                grid-template-columns: 1fr;
                gap: 13px;
                margin-top: 21px;
            }

            .content-card {
                min-height: auto;
                padding: 21px;
            }

            .main-nav a {
                font-size: 12px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>

<body>
    <div class="reading-progress" aria-hidden="true"><span></span></div>
    <div class="ambient ambient-one" aria-hidden="true"></div>
    <div class="ambient ambient-two" aria-hidden="true"></div>
    <header class="site-header">
        <div class="nav-container">
            <a class="brand" href="#hero" aria-label="{$safeTitle} home"><span class="brand-mark" aria-hidden="true"></span><span>{$safeTitle}</span></a>
            <nav class="main-nav" aria-label="Main navigation">
                {$navigationHtml}
            </nav>
        </div>
    </header>

    <main>
        {$sectionsHtml}
    </main>

    <footer class="site-footer">
        <p>&copy; {$safeTitle}. All rights reserved.</p>
    </footer>
    <script>
        (function () {
            var progress = document.querySelector('.reading-progress span');
            function updateProgress() {
                var scrollable = document.documentElement.scrollHeight - window.innerHeight;
                var percentage = scrollable > 0 ? (window.scrollY / scrollable) * 100 : 0;
                progress.style.width = Math.min(100, Math.max(0, percentage)) + '%';
            }
            window.addEventListener('scroll', updateProgress, { passive: true });
            updateProgress();
        })();
    </script>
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
            : '#315B4C';
    }

/**
 * Render and save a private preview, even when factual review
 * is still required. This does NOT approve or change section status.
 */
public function renderPreviewAndSave(
    WebsiteGeneration $generation
): WebsiteGeneration {
    if (!in_array($generation->status, ['completed', 'needs_review'], true)) {
        throw new RuntimeException(
            'This website generation is not ready for preview.'
        );
    }

    $generation->load('sections');

    if ($generation->sections->isEmpty()) {
        throw new RuntimeException(
            'Cannot render a website without sections.'
        );
    }

    // Generate the complete HTML without changing validation statuses.
    $completeHtml = $this->render($generation);

    $hasContact = $generation->sections->contains(
        fn ($section) => $section->section_key === 'contact'
    );

    DB::transaction(function () use (
        $generation,
        $completeHtml,
        $hasContact
    ) {
        $generation->update([
            'generated_html' => $completeHtml,
        ]);

        foreach ($generation->sections as $section) {
            $sectionHtml = $this->renderSection(
                $section->section_key,
                $section->section_name,
                $section->content_data ?? [],
                $hasContact
            );

            // Save HTML only. Preserve the original section status
            // and validation_data.
            $section->update([
                'html_content' => $sectionHtml,
            ]);
        }
    });

    return $generation->fresh()->load('sections');
}

    /**
     * Render and persist an approved website and its sections.
     *
     * Only completed generations containing renderable sections
     * may be rendered. Owner-confirmed sections are stored as
     * "generated" by the editing service and pass this guard.
     */
    public function renderAndSave(
        WebsiteGeneration $generation
    ): WebsiteGeneration {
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

        DB::transaction(function () use ($generation, $completeHtml) {
            $generation->update([
                'generated_html' => $completeHtml,
            ]);

            foreach ($generation->sections as $section) {
                $sectionHtml = $this->renderSection(
                    $section->section_key,
                    $section->section_name,
                    $section->content_data ?? [],
                    $generation->sections->contains(
                        fn ($item) => $item->section_key === 'contact'
                    )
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
