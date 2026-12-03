<?php

declare(strict_types=1);

namespace App\Model;

use Time\Duration;

/**
 * Immutable result for a single scanned URL.
 * Uses PHP 8.6 readonly property defaults and native Time\Duration.
 */
final class LinkResult
{
    public readonly string $schemaVersion = '2.0';

    public function __construct(
        public readonly int $index,
        public readonly string $url,
        public readonly string $finalUrl,
        public readonly int $statusCode,
        public readonly string $title,
        public readonly string $snippet,
        public readonly string $contentType,
        public readonly Duration $duration,
        public readonly ?string $error = null,
    ) {}

    public function isOk(): bool
    {
        return $this->error === null && $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public function durationMs(): float
    {
        return round(($this->duration->seconds * 1000) + ($this->duration->nanoseconds / 1_000_000), 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'index' => $this->index,
            'url' => $this->url,
            'final_url' => $this->finalUrl,
            'status_code' => $this->statusCode,
            'ok' => $this->isOk(),
            'title' => $this->title,
            'snippet' => $this->snippet,
            'content_type' => $this->contentType,
            'duration_ms' => $this->durationMs(),
            'error' => $this->error,
        ];
    }
}
