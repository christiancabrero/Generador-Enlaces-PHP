<?php

declare(strict_types=1);

namespace App\Service;

use App\Config\ExtractionMode;
use Dom\HTMLDocument;
use JsonException;
use Throwable;

/**
 * Extracts titles and descriptions from HTML or JSON responses.
 * Uses PHP 8.6 Partial Function Application (?), Pipe Operator (|>),
 * native Dom\HTMLDocument, and improved json_decode diagnostics.
 */
final class ContentExtractor
{
    /**
     * @return array{title: string, snippet: string}
     */
    public function extract(
        string $body,
        string $contentType,
        ExtractionMode $mode,
        string $pattern,
    ): array {
        $trimmed = ltrim($body);
        if ($trimmed === '') {
            return ['title' => '', 'snippet' => ''];
        }

        $isJson = str_contains(strtolower($contentType), 'json')
            || str_starts_with($trimmed, '{')
            || str_starts_with($trimmed, '[');

        return match ($mode) {
            ExtractionMode::Json => $this->extractFromJson($trimmed, $pattern),
            ExtractionMode::Regex => $this->extractFromRegex($body, $pattern),
            ExtractionMode::Css => $this->extractFromCss($body, $pattern),
            ExtractionMode::Auto => $isJson
                ? $this->extractFromJson($trimmed, $pattern)
                : $this->extractAutoHtml($body),
        };
    }

    /**
     * @return array{title: string, snippet: string}
     */
    private function extractFromJson(string $json, string $pattern): array
    {
        try {
            $data = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return ['title' => '', 'snippet' => ''];
        }

        if (!is_array($data)) {
            return ['title' => $this->cleanText((string) $data), 'snippet' => ''];
        }

        $title = '';
        if ($pattern !== '') {
            $value = $this->resolveDotPath($data, $pattern);
            $title = is_scalar($value) ? $this->cleanText((string) $value) : '';
        }

        if ($title === '') {
            foreach (['title', 'name', 'headline', 'subject', 'login', 'username', 'id'] as $key) {
                if (isset($data[$key]) && is_scalar($data[$key])) {
                    $title = $this->cleanText((string) $data[$key]);
                    break;
                }
            }
        }

        $snippet = '';
        foreach (['description', 'summary', 'body', 'species', 'category', 'status', 'url'] as $key) {
            if (isset($data[$key]) && is_scalar($data[$key])) {
                $snippet = $this->truncate($this->cleanText((string) $data[$key]), 140);
                break;
            }
        }

        return ['title' => $title, 'snippet' => $snippet];
    }

    /**
     * @return array{title: string, snippet: string}
     */
    private function extractFromCss(string $html, string $selector): array
    {
        $doc = $this->parseHtml($html);
        if ($doc === null) {
            return $this->extractAutoHtml($html);
        }

        $title = '';
        $selectors = $selector !== ''
            ? array_map(trim(?), explode(',', $selector))
            : ['h1', 'title', 'h2', 'h3'];

        foreach ($selectors as $sel) {
            if ($sel === '') {
                continue;
            }
            try {
                $node = $doc->querySelector($sel);
                if ($node !== null) {
                    $candidate = $this->cleanText($node->textContent ?? '');
                    if ($candidate !== '') {
                        $title = $candidate;
                        break;
                    }
                }
            } catch (Throwable) {
                // Invalid CSS selector; try next or fallback
            }
        }

        if ($title === '') {
            $fallback = $this->extractAutoHtml($html);
            $title = $fallback['title'];
        }

        return [
            'title' => $this->truncate($title, 180),
            'snippet' => $this->extractMetaDescription($doc),
        ];
    }

    /**
     * @return array{title: string, snippet: string}
     */
    private function extractFromRegex(string $body, string $pattern): array
    {
        $regex = $pattern !== '' ? $pattern : '/<h3[^>]*>(.*?)<\/h3>/is';

        // Ensure regex has delimiters; if user entered raw pattern, wrap with /.../is
        if (!preg_match('/^([\/#~%]).+\1[imsxuADSUXJ]*$/', $regex)) {
            $regex = '/' . str_replace('/', '\/', $regex) . '/is';
        }

        $matched = @preg_match($regex, $body, $matches);
        if ($matched === 1) {
            $raw = $matches[1] ?? $matches[0] ?? '';
            return [
                'title' => $this->truncate($this->cleanText($raw), 180),
                'snippet' => '',
            ];
        }

        return ['title' => '', 'snippet' => ''];
    }

    /**
     * @return array{title: string, snippet: string}
     */
    private function extractAutoHtml(string $html): array
    {
        $doc = $this->parseHtml($html);
        if ($doc !== null) {
            foreach (['title', 'h1', 'h2', 'h3'] as $tag) {
                $node = $doc->querySelector($tag);
                if ($node !== null) {
                    $candidate = $this->cleanText($node->textContent ?? '');
                    if ($candidate !== '') {
                        return [
                            'title' => $this->truncate($candidate, 180),
                            'snippet' => $this->extractMetaDescription($doc),
                        ];
                    }
                }
            }
        }

        if (preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $m)) {
            return [
                'title' => $this->truncate($this->cleanText($m[1]), 180),
                'snippet' => '',
            ];
        }

        if (preg_match('/<h[1-3][^>]*>(.*?)<\/h[1-3]>/is', $html, $m)) {
            return [
                'title' => $this->truncate($this->cleanText($m[1]), 180),
                'snippet' => '',
            ];
        }

        return ['title' => '', 'snippet' => ''];
    }

    private function parseHtml(string $html): ?HTMLDocument
    {
        try {
            // Limit DOM parsing to first 512 KB for speed and memory safety
            $slice = strlen($html) > 524_288 ? substr($html, 0, 524_288) : $html;
            return HTMLDocument::createFromString($slice, LIBXML_NOERROR);
        } catch (Throwable) {
            return null;
        }
    }

    private function extractMetaDescription(HTMLDocument $doc): string
    {
        try {
            $meta = $doc->querySelector('meta[name="description"]')
                ?? $doc->querySelector('meta[property="og:description"]');
            $content = $meta?->getAttribute('content') ?? '';
            return $this->truncate($this->cleanText($content), 160);
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * @param array<mixed> $data
     */
    private function resolveDotPath(array $data, string $path): mixed
    {
        $segments = explode('.', $path);
        $current = $data;

        foreach ($segments as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
            } else {
                return null;
            }
        }

        return $current;
    }

    /**
     * Clean text pipeline using PHP 8.5+ pipe operator (|>) and PHP 8.6 PFA (?).
     */
    private function cleanText(string $raw): string
    {
        $decodeEntities = html_entity_decode(?, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $collapseSpaces = preg_replace('/\s+/u', ' ', ?);

        return (string) (
            $raw
            |> strip_tags(...)
            |> $decodeEntities
            |> $collapseSpaces
            |> trim(...)
        );
    }

    private function truncate(string $text, int $maxLength): string
    {
        if (mb_strlen($text, 'UTF-8') <= $maxLength) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, $maxLength - 1, 'UTF-8')) . '…';
    }
}
