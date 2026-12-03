<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\LinkResult;
use App\Model\ScanConfig;
use App\Model\ScanSummary;
use CurlHandle;
use SortDirection;
use Time\Duration;

/**
 * Concurrent HTTP link scanner powered by curl_multi, PHP 8.6 Time\Duration,
 * and SortDirection. Supports streaming callbacks for real-time SSE updates.
 */
final class LinkScanner
{
    public function __construct(
        private readonly ContentExtractor $extractor = new ContentExtractor(),
    ) {}

    /**
     * @param null|callable(LinkResult, int, int): void $onResult
     * @return array{results: list<LinkResult>, summary: ScanSummary}
     */
    public function scan(ScanConfig $config, ?callable $onResult = null): array
    {
        $scanStartNs = hrtime(true);
        $indices = $config->indices();
        $total = count($indices);

        // Validate DNS resolution once for the target host (SSRF protection)
        if ($total > 0) {
            UrlTemplate::assertResolvedHostIsPublic($config->template->build($indices[0]));
        }

        $results = [];
        $processed = 0;

        $chunks = array_chunk($indices, $config->concurrency);
        foreach ($chunks as $chunkIndex => $chunk) {
            if ($chunkIndex > 0 && $config->delayMs > 0) {
                usleep($config->delayMs * 1000);
            }

            $batchResults = $this->fetchBatch($chunk, $config);
            foreach ($batchResults as $result) {
                $processed++;
                if (!$config->onlyOk || $result->isOk()) {
                    $results[] = $result;
                }
                if ($onResult !== null) {
                    $onResult($result, $processed, $total);
                }
            }
        }

        $results = $this->sortResults($results, $config->sortBy, $config->sortDirection);

        $elapsed = Duration::fromNanoseconds(max(0, hrtime(true) - $scanStartNs));
        $okCount = count(array_filter($results, static fn (LinkResult $r): bool => $r->isOk()));
        $errorCount = count($results) - $okCount;

        $avgLatency = $results !== []
            ? array_sum(array_map(static fn (LinkResult $r): float => $r->durationMs(), $results)) / count($results)
            : 0.0;

        $summary = new ScanSummary(
            totalRequested: $total,
            totalReturned: count($results),
            okCount: $okCount,
            errorCount: $errorCount,
            elapsed: $elapsed,
            averageLatencyMs: $avgLatency,
        );

        return ['results' => $results, 'summary' => $summary];
    }

    /**
     * @param list<int> $indices
     * @return list<LinkResult>
     */
    private function fetchBatch(array $indices, ScanConfig $config): array
    {
        $multi = curl_multi_init();
        /** @var array<int, array{handle: CurlHandle, index: int, url: string, startNs: int}> $handles */
        $handles = [];

        foreach ($indices as $id) {
            $url = $config->template->build($id);
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_CONNECTTIMEOUT => min($config->timeoutSeconds, 8),
                CURLOPT_TIMEOUT => $config->timeoutSeconds,
                CURLOPT_USERAGENT => $config->userAgent,
                CURLOPT_ENCODING => '',
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER => [
                    'Accept: text/html,application/xhtml+xml,application/json;q=0.9,*/*;q=0.8',
                    'Accept-Language: es,en;q=0.9',
                ],
            ]);

            curl_multi_add_handle($multi, $ch);
            $handles[(int) $ch] = [
                'handle' => $ch,
                'index' => $id,
                'url' => $url,
                'startNs' => hrtime(true),
            ];
        }

        do {
            $status = curl_multi_exec($multi, $active);
            if ($active > 0) {
                curl_multi_select($multi, 0.2);
            }
        } while ($active > 0 && $status === CURLM_OK);

        $results = [];
        foreach ($handles as $meta) {
            $ch = $meta['handle'];
            $body = (string) curl_multi_getcontent($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $finalUrl = (string) (curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) ?: $meta['url']);
            $contentType = (string) (curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: '');
            $curlErr = curl_error($ch);
            $totalTimeSec = (float) curl_getinfo($ch, CURLINFO_TOTAL_TIME);

            $durationNs = $totalTimeSec > 0
                ? (int) round($totalTimeSec * 1_000_000_000)
                : max(0, hrtime(true) - $meta['startNs']);

            $duration = Duration::fromNanoseconds($durationNs);
            $error = $curlErr !== '' ? $curlErr : ($httpCode >= 400 || $httpCode === 0 ? "HTTP {$httpCode}" : null);

            $extracted = $body !== ''
                ? $this->extractor->extract($body, $contentType, $config->extractionMode, $config->pattern)
                : ['title' => '', 'snippet' => ''];

            $results[] = new LinkResult(
                index: $meta['index'],
                url: $meta['url'],
                finalUrl: $finalUrl,
                statusCode: $httpCode,
                title: $extracted['title'],
                snippet: $extracted['snippet'],
                contentType: $contentType,
                duration: $duration,
                error: $error,
            );

            curl_multi_remove_handle($multi, $ch);
        }

        curl_multi_close($multi);

        return $results;
    }

    /**
     * Sorts results using PHP 8.6 native SortDirection enum.
     *
     * @param list<LinkResult> $results
     * @return list<LinkResult>
     */
    private function sortResults(array $results, string $sortBy, SortDirection $direction): array
    {
        $multiplier = $direction === SortDirection::Descending ? -1 : 1;

        usort($results, static function (LinkResult $a, LinkResult $b) use ($sortBy, $multiplier): int {
            $cmp = match ($sortBy) {
                'status' => $a->statusCode <=> $b->statusCode,
                'title' => strcasecmp($a->title, $b->title),
                'latency' => Duration::compare($a->duration, $b->duration),
                default => $a->index <=> $b->index,
            };

            return $cmp * $multiplier;
        });

        return $results;
    }
}
