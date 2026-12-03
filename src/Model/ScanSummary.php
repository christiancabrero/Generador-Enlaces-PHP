<?php

declare(strict_types=1);

namespace App\Model;

use Time\Duration;

/**
 * Aggregated metrics for a completed scan session.
 */
final class ScanSummary
{
    public function __construct(
        public readonly int $totalRequested,
        public readonly int $totalReturned,
        public readonly int $okCount,
        public readonly int $errorCount,
        public readonly Duration $elapsed,
        public readonly float $averageLatencyMs,
        public readonly ?int $savedScanId = null,
    ) {}

    public function elapsedMs(): float
    {
        return round(($this->elapsed->seconds * 1000) + ($this->elapsed->nanoseconds / 1_000_000), 1);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'total_requested' => $this->totalRequested,
            'total_returned' => $this->totalReturned,
            'ok_count' => $this->okCount,
            'error_count' => $this->errorCount,
            'elapsed_ms' => $this->elapsedMs(),
            'average_latency_ms' => round($this->averageLatencyMs, 1),
            'saved_scan_id' => $this->savedScanId,
            'php_version' => PHP_VERSION,
        ];
    }
}
