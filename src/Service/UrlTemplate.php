<?php

declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;
use Uri\Rfc3986\Uri;

/**
 * Validates and expands URL templates using PHP's native Uri\Rfc3986\Uri parser.
 * Supports:
 *   - Prefix mode (v1 compatible): https://es.wikipedia.org/?curid=
 *   - Placeholder mode:            https://xkcd.com/{id}/
 *   - Zero-padded placeholder:     https://oeis.org/A{id:06}
 */
final class UrlTemplate
{
    private const array ALLOWED_SCHEMES = ['http', 'https'];
    private const array BLOCKED_HOSTS = ['localhost', '127.0.0.1', '::1', '0.0.0.0'];

    public readonly string $rawTemplate;
    public readonly int $defaultPadding;

    public function __construct(string $rawTemplate, int $defaultPadding = 0)
    {
        $normalized = trim($rawTemplate);
        if ($normalized === '') {
            throw new InvalidArgumentException('URL template cannot be empty.');
        }

        if (!preg_match('#^https?://#i', $normalized)) {
            $normalized = 'https://' . $normalized;
        }

        $this->rawTemplate = $normalized;
        $this->defaultPadding = clamp($defaultPadding, 0, 12);

        // Validate structure with a sample ID
        $sample = $this->build(1);
        $this->assertSafePublicUrl($sample);
    }

    public function build(int $id): string
    {
        if (preg_match('/\{id(?::0?(\d+))?\}/', $this->rawTemplate, $matches)) {
            $padWidth = isset($matches[1]) && $matches[1] !== ''
                ? clamp((int) $matches[1], 0, 12)
                : $this->defaultPadding;

            $formatted = $this->formatId($id, $padWidth);
            return (string) preg_replace('/\{id(?::0?\d+)?\}/', $formatted, $this->rawTemplate);
        }

        return $this->rawTemplate . $this->formatId($id, $this->defaultPadding);
    }

    public function assertSafePublicUrl(string $url): Uri
    {
        $uri = Uri::parse($url);
        if ($uri === null) {
            throw new InvalidArgumentException("Invalid RFC 3986 URL: {$url}");
        }

        $scheme = strtolower((string) $uri->getScheme());
        if (!in_array($scheme, self::ALLOWED_SCHEMES, true)) {
            throw new InvalidArgumentException('Only http:// and https:// URLs are allowed.');
        }

        $host = strtolower((string) $uri->getHost());
        if ($host === '') {
            throw new InvalidArgumentException('URL must include a valid host.');
        }

        if (
            in_array($host, self::BLOCKED_HOSTS, true)
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            throw new InvalidArgumentException("Blocked private or local host: {$host}");
        }

        // If host is an IP literal, reject private and reserved ranges (SSRF protection)
        $cleanHost = trim($host, '[]');
        if (filter_var($cleanHost, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($cleanHost, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException("Private or reserved IP addresses are not allowed: {$cleanHost}");
            }
        }

        return $uri;
    }

    /**
     * Verifies resolved DNS IP addresses are public before making an HTTP request.
     */
    public static function assertResolvedHostIsPublic(string $url): void
    {
        $uri = Uri::parse($url);
        $host = strtolower(trim((string) ($uri?->getHost() ?? ''), '[]'));
        if ($host === '') {
            throw new InvalidArgumentException('Invalid URL host.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException("Blocked private IP: {$host}");
            }
            return;
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (!is_array($records) || $records === []) {
            return;
        }

        foreach ($records as $record) {
            $ip = $record['ip'] ?? $record['ipv6'] ?? null;
            if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                throw new InvalidArgumentException("Host resolves to a restricted IP address: {$host}");
            }
        }
    }

    private function formatId(int $id, int $padWidth): string
    {
        if ($padWidth > 0 && $id >= 0) {
            return str_pad((string) $id, $padWidth, '0', STR_PAD_LEFT);
        }

        return (string) $id;
    }
}
