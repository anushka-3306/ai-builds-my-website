<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WebpageTextExtractor
{
    private const MAX_HTML_BYTES = 2000000;
    private const MAX_TEXT_CHARS = 100000;

    public function extract(string $url): string
    {
        $parts = parse_url($url);

        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])) {
            throw new RuntimeException('Please provide a valid public HTTP or HTTPS webpage URL.');
        }

        $host = strtolower(rtrim($parts['host'], '.'));

        if ($host === 'localhost' || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')) {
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
        if (!str_contains($contentType, 'text/html')
            && !str_contains($contentType, 'application/xhtml+xml')) {
            throw new RuntimeException('The URL does not point to an HTML webpage.');
        }

        $html = $response->body();
        if ($html === '' || strlen($html) > self::MAX_HTML_BYTES) {
            throw new RuntimeException('The webpage is empty or too large to process.');
        }

        $text = $this->htmlToText($html);
        if (mb_strlen($text) < 80) {
            throw new RuntimeException('Not enough readable text was found on this webpage.');
        }

        return mb_substr($text, 0, self::MAX_TEXT_CHARS);
    }

    private function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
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
        foreach (['script', 'style', 'noscript', 'svg', 'iframe', 'nav', 'footer', 'header', 'form'] as $tag) {
            $nodes = $xpath->query('//' . $tag);
            if ($nodes) {
                foreach ($nodes as $node) {
                    $node->parentNode?->removeChild($node);
                }
            }
        }

        $body = $xpath->query('//body')->item(0);
        $rawText = $body?->textContent ?? $document->textContent ?? '';
        $text = html_entity_decode($rawText, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/\R{3,}/u', "\n\n", $text) ?? $text;

        return trim(str_replace("\u{00A0}", ' ', $text));
    }
}
