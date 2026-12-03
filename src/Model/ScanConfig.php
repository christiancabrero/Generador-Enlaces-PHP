<?php

declare(strict_types=1);

namespace App\Model;

use App\Config\ExtractionMode;
use App\Service\UrlTemplate;
use InvalidArgumentException;
use SortDirection;

/**
 * Validated scan configuration leveraging PHP 8.6 clamp(), SortDirection enum,
 * and readonly property defaults.
 */
final class ScanConfig
{
    public const int MAX_ITEMS = 200;

    public readonly string $userAgent = 'GeneradorEnlacesPHP/2.0 (+https://github.com/christiancabrero/Generador-Enlaces-PHP; PHP/8.6)';

    public function __construct(
        public readonly UrlTemplate $template,
        public readonly int $start,
        public readonly int $end,
        public readonly int $step,
        public readonly int $padding,
        public readonly ExtractionMode $extractionMode,
        public readonly string $pattern,
        public readonly int $concurrency,
        public readonly int $timeoutSeconds,
        public readonly int $delayMs,
        public readonly bool $onlyOk,
        public readonly bool $saveSqlite,
        public readonly SortDirection $sortDirection,
        public readonly string $sortBy,
    ) {}

    /**
     * @param array<string, mixed> $input
     */
    public static function fromArray(array $input): self
    {
        $rawUrl = trim((string) ($input['url'] ?? $input['direccion'] ?? ''));
        if ($rawUrl === '') {
            throw new InvalidArgumentException('URL template is required.');
        }

        $start = (int) ($input['start'] ?? $input['inicio'] ?? 1);
        $end = (int) ($input['end'] ?? $input['fin'] ?? 10);

        if ($end < $start) {
            [$start, $end] = [$end, $start];
        }

        $step = clamp((int) ($input['step'] ?? 1), 1, 1000);
        $padding = clamp((int) ($input['padding'] ?? 0), 0, 12);

        $count = (int) floor(($end - $start) / $step) + 1;
        if ($count > self::MAX_ITEMS) {
            $end = $start + ((self::MAX_ITEMS - 1) * $step);
        }

        $template = new UrlTemplate($rawUrl, $padding);

        $mode = ExtractionMode::fromInput((string) ($input['mode'] ?? 'auto'));
        $pattern = trim((string) ($input['pattern'] ?? ''));

        $concurrency = clamp((int) ($input['concurrency'] ?? 5), 1, 15);
        $timeoutSeconds = clamp((int) ($input['timeout'] ?? $input['limite'] ?? 12), 3, 60);
        $delayMs = clamp((int) ($input['delay_ms'] ?? 0), 0, 2000);

        $onlyOk = filter_var($input['only_ok'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $saveSqlite = filter_var($input['save_sqlite'] ?? false, FILTER_VALIDATE_BOOLEAN);

        $sortDirRaw = strtolower(trim((string) ($input['sort_dir'] ?? 'asc')));
        $sortDirection = $sortDirRaw === 'desc'
            ? SortDirection::Descending
            : SortDirection::Ascending;

        $sortBy = match (strtolower(trim((string) ($input['sort_by'] ?? 'index')))) {
            'status', 'title', 'latency' => strtolower(trim((string) $input['sort_by'])),
            default => 'index',
        };

        return new self(
            template: $template,
            start: $start,
            end: $end,
            step: $step,
            padding: $padding,
            extractionMode: $mode,
            pattern: $pattern,
            concurrency: $concurrency,
            timeoutSeconds: $timeoutSeconds,
            delayMs: $delayMs,
            onlyOk: $onlyOk,
            saveSqlite: $saveSqlite,
            sortDirection: $sortDirection,
            sortBy: $sortBy,
        );
    }

    /**
     * @return list<int>
     */
    public function indices(): array
    {
        $ids = [];
        for ($i = $this->start; $i <= $this->end; $i += $this->step) {
            $ids[] = $i;
        }
        return $ids;
    }

    public function totalCount(): int
    {
        return (int) floor(($this->end - $this->start) / $this->step) + 1;
    }
}
