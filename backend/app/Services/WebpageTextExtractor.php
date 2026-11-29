<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WebpageTextExtractor
{
    private const MAX_HTML_BYTES = 2000000;
    private const MAX_TEXT_CHARS = 100000;
    private const MAX_IMAGES = 20;

    public function extract(string $url): string
    {
        $html = $this->fetchHtml($url);

        $text = $this->htmlToText($html);

        if (mb_strlen($text) < 80) {
            throw new RuntimeException('Not enough readable text was found on this webpage.');
        }

        return mb_substr($text, 0, self::MAX_TEXT_CHARS);
    }

    /**
     * Extract real image URLs and their metadata from a webpage.
     */
    public function extractImages(string $url): array
    {
        $html = $this->fetchHtml($url);

        $previous = libxml_use_internal_errors(true);

        $document = new \DOMDocument('1.0', 'UTF-8');

        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            throw new RuntimeException('The webpage could not be parsed for images.');
        }

        $xpath = new \DOMXPath($document);

        $images = [];

        // Main preview and social-sharing images.
        $metaQueries = [
            '//meta[@property="og:image"]/@content',
            '//meta[@name="twitter:image"]/@content',
            '//meta[@name="twitter:image:src"]/@content',
            '//link[contains(concat(" ", normalize-space(@rel), " "), " image_src ")]/@href',
        ];

        foreach ($metaQueries as $query) {
            $nodes = $xpath->query($query);

            if (!$nodes) {
                continue;
            }

            foreach ($nodes as $node) {
                $this->addImage(
                    $images,
                    $node->nodeValue ?? '',
                    '',
                    $url
                );
            }
        }

        // Regular, lazy-loaded and responsive images.
        $imageNodes = $xpath->query('//img');

        if ($imageNodes) {
            foreach ($imageNodes as $imageNode) {
                $candidates = [
                    $imageNode->getAttribute('src'),
                    $imageNode->getAttribute('data-src'),
                    $imageNode->getAttribute('data-original'),
                    $imageNode->getAttribute('data-lazy-src'),
                ];

                // Prefer the largest candidate from srcset when available.
                $srcset = $imageNode->getAttribute('srcset');

                if ($srcset !== '') {
                    $srcsetCandidates = [];

                    foreach (explode(',', $srcset) as $candidate) {
                        $parts = preg_split('/\s+/', trim($candidate));

                        if (!empty($parts[0])) {
                            $descriptor = $parts[1] ?? '';
                            $width = 0;

                            if (preg_match('/(\d+)w/', $descriptor, $matches)) {
                                $width = (int) $matches[1];
                            }

                            $srcsetCandidates[] = [
                                'url' => $parts[0],
                                'width' => $width,
                            ];
                        }
                    }

                    usort(
                        $srcsetCandidates,
                        fn ($a, $b) => $b['width'] <=> $a['width']
                    );

                    foreach ($srcsetCandidates as $candidate) {
                        $candidates[] = $candidate['url'];
                    }
                }

               foreach ($candidates as $candidate) {
    $context = $this->extractImageContext($imageNode);

    $this->addImage(
        $images,
        $candidate,
        $imageNode->getAttribute('alt'),
        $url,
        $imageNode->getAttribute('width'),
        $imageNode->getAttribute('height'),
        $context['context_heading'],
        $context['context_text'],
        $context['context_container']
    );
}
            }
        }

        return array_slice(array_values($images), 0, self::MAX_IMAGES);
    }

    private function fetchHtml(string $url): string
    {
        $parts = parse_url($url);

        if (
            !is_array($parts)
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
        ) {
            throw new RuntimeException('Please provide a valid public HTTP or HTTPS webpage URL.');
        }

        $host = strtolower(rtrim($parts['host'], '.'));

        if (
            $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
        ) {
            throw new RuntimeException('This website address is not allowed.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            if (!$this->isPublicIp($host)) {
                throw new RuntimeException('This website address is not allowed.');
            }
        } else {
            $ips = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                ? [$host]
                : (gethostbynamel($host) ?: []);

            if (!$ips) {
                throw new RuntimeException('The website address could not be resolved.');
            }

            foreach ($ips as $ip) {
                if (!$this->isPublicIp($ip)) {
                    throw new RuntimeException('This website resolves to a non-public network address.');
                }
            }
        }

        $response = Http::withoutRedirecting()
            ->connectTimeout(8)
            ->timeout(20)
            ->withHeaders([
                'User-Agent' => 'SiteCraftAI/1.0 (+website content extraction)',
                'Accept' => 'text/html,application/xhtml+xml',
            ])
            ->get($url);

        if ($response->status() >= 300 && $response->status() < 400) {
            throw new RuntimeException('This URL redirects. Please submit its final destination URL.');
        }

        if (!$response->successful()) {
            throw new RuntimeException('The website returned an unsuccessful HTTP response.');
        }

        $contentType = strtolower($response->header('Content-Type', ''));

        if (
            !str_contains($contentType, 'text/html')
            && !str_contains($contentType, 'application/xhtml+xml')
        ) {
            throw new RuntimeException('The URL does not point to an HTML webpage.');
        }

        $html = $response->body();

        if ($html === '' || strlen($html) > self::MAX_HTML_BYTES) {
            throw new RuntimeException('The webpage is empty or too large to process.');
        }

        return $html;
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) !== false;
    }


/**
 * Extract meaningful surrounding text for an image.
 *
 * Works with common semantic HTML containers and
 * falls back to nearby parent elements.
 */
private function extractImageContext(
    \DOMElement $imageNode
): array {
    $contextHeading = '';
    $contextText = '';
    $contextContainer = '';

    $document = $imageNode->ownerDocument;

    if (!$document) {
        return [
            'context_heading' => '',
            'context_text' => '',
            'context_container' => '',
        ];
    }

    $xpath = new \DOMXPath($document);

    // Find the closest meaningful content container.
    $container = null;
    $current = $imageNode;

    for ($level = 0; $level < 6 && $current; $level++) {
        $tag = strtolower($current->tagName);

        $class = strtolower($current->getAttribute('class'));

        $isMeaningfulContainer = in_array(
            $tag,
            ['article', 'section', 'figure', 'li'],
            true
        ) || preg_match(
            '/product|card|item|gallery|feature|banner|content/',
            $class
        );

        if ($isMeaningfulContainer) {
            $container = $current;
            break;
        }

        $current = $current->parentNode instanceof \DOMElement
            ? $current->parentNode
            : null;
    }

    // Fall back to the nearest available parent.
    if (!$container) {
        $container = $imageNode->parentNode;
    }

    if (!$container instanceof \DOMElement) {
        return [
            'context_heading' => '',
            'context_text' => '',
            'context_container' => '',
        ];
    }

    // Extract headings within the selected container.
    $headingNodes = $xpath->query(
        './/h1 | .//h2 | .//h3 | .//h4 | .//h5 | .//h6',
        $container
    );

    if ($headingNodes && $headingNodes->length > 0) {
        $contextHeading = trim(
            $headingNodes->item(0)->textContent
        );
    }

    // Collect container text while excluding non-content elements.
    $containerClone = $container->cloneNode(true);

    if ($containerClone instanceof \DOMElement) {
        $cloneXPath = new \DOMXPath(
            $containerClone->ownerDocument
        );

        foreach ([
            './/script',
            './/style',
            './/noscript',
            './/svg',
            './/iframe',
            './/button',
            './/input',
        ] as $query) {
            $nodes = $cloneXPath->query(
                $query,
                $containerClone
            );

            if ($nodes) {
                foreach ($nodes as $node) {
                    $node->parentNode?->removeChild($node);
                }
            }
        }

        $contextContainer = trim(
            preg_replace(
                '/\s+/u',
                ' ',
                $containerClone->textContent
            ) ?? ''
        );
    }

    // Capture nearby text separately from the full container.
    $contextText = $contextContainer;

    return [
        'context_heading' => mb_substr($contextHeading, 0, 300),
        'context_text' => mb_substr($contextText, 0, 1000),
        'context_container' => mb_substr($contextContainer, 0, 2000),
    ];
}

/**
 * Add a validated image and its surrounding webpage context.
 */
private function addImage(
    array &$images,
    string $imageUrl,
    string $alt,
    string $pageUrl,
    string $width = '',
    string $height = '',
    string $contextHeading = '',
    string $contextText = '',
    string $contextContainer = ''
): void {
    $imageUrl = trim(
        html_entity_decode(
            $imageUrl,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        )
    );

    if (
        $imageUrl === '' ||
        str_starts_with(strtolower($imageUrl), 'data:')
    ) {
        return;
    }

    $imageUrl = $this->resolveUrl($imageUrl, $pageUrl);

    if (!$imageUrl) {
        return;
    }

    $scheme = strtolower(
        (string) parse_url($imageUrl, PHP_URL_SCHEME)
    );

    if (!in_array($scheme, ['http', 'https'], true)) {
        return;
    }

    $path = strtolower(
        (string) parse_url($imageUrl, PHP_URL_PATH)
    );

    if (preg_match('/\.svg$/i', $path)) {
        return;
    }

    // Filter tiny images likely to be icons or tracking pixels.
    if (
        ($width !== '' && is_numeric($width) &&
            (int) $width > 0 && (int) $width < 100)
        ||
        ($height !== '' && is_numeric($height) &&
            (int) $height > 0 && (int) $height < 100)
    ) {
        return;
    }

    $key = $imageUrl;

    $metadata = [
        'image_url' => $imageUrl,
        'alt' => trim($alt),
        'source_page' => $pageUrl,
        'width' => is_numeric($width) ? (int) $width : null,
        'height' => is_numeric($height) ? (int) $height : null,
        'context_heading' => trim($contextHeading),
        'context_text' => trim($contextText),
        'context_container' => trim($contextContainer),
    ];

    if (!isset($images[$key])) {
        $images[$key] = $metadata;
        return;
    }

    // Preserve useful metadata when the same image is found again.
    foreach ([
        'alt',
        'context_heading',
        'context_text',
        'context_container',
    ] as $field) {
        if (
            $images[$key][$field] === '' &&
            $metadata[$field] !== ''
        ) {
            $images[$key][$field] = $metadata[$field];
        }
    }

    if ($images[$key]['width'] === null) {
        $images[$key]['width'] = $metadata['width'];
    }

    if ($images[$key]['height'] === null) {
        $images[$key]['height'] = $metadata['height'];
    }
}


    /**
     * Resolve relative image URLs against the source webpage.
     */
    private function resolveUrl(string $imageUrl, string $pageUrl): ?string
    {
        if (str_starts_with($imageUrl, '//')) {
            $scheme = parse_url($pageUrl, PHP_URL_SCHEME);

            return $scheme . ':' . $imageUrl;
        }

        if (preg_match('/^https?:\/\//i', $imageUrl)) {
            return $imageUrl;
        }

        $parts = parse_url($pageUrl);

        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $base = $parts['scheme'] . '://' . $parts['host'];

        if (isset($parts['port'])) {
            $base .= ':' . $parts['port'];
        }

        if (str_starts_with($imageUrl, '/')) {
            return $base . $imageUrl;
        }

        $path = $parts['path'] ?? '/';
        $directory = rtrim(dirname($path), '/');

        return $base . ($directory ? $directory . '/' : '/') . $imageUrl;
    }

    private function htmlToText(string $html): string
    {
        $previous = libxml_use_internal_errors(true);

        $document = new \DOMDocument('1.0', 'UTF-8');

        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$loaded) {
            throw new RuntimeException('The webpage could not be parsed.');
        }

        $xpath = new \DOMXPath($document);

        foreach ([
            'script', 'style', 'noscript', 'svg',
            'iframe', 'nav', 'footer', 'header', 'form'
        ] as $tag) {
            $nodes = $xpath->query('//' . $tag);

            if ($nodes) {
                foreach ($nodes as $node) {
                    $node->parentNode?->removeChild($node);
                }
            }
        }

        $body = $xpath->query('//body')->item(0);

        $rawText = $body?->textContent ?? $document->textContent ?? '';

        $text = html_entity_decode(
            $rawText,
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );

        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\R{3,}/u', "\n\n", $text) ?? $text;

        return trim(str_replace("\u{00A0}", ' ', $text));
    }
}
