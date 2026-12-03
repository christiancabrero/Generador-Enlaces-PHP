<?php

declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';

use App\Config\ExampleSites;
use App\Config\ExportFormat;
use App\Model\LinkResult;
use App\Model\ScanConfig;
use App\Model\ScanSummary;
use App\Service\Exporter;
use App\Service\LinkScanner;
use App\Storage\SqliteRepository;

$action = strtolower(trim((string) ($_GET['action'] ?? $_POST['action'] ?? 'presets')));

$sendJson = static function (array $payload, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
};

$readInput = static function (): array {
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_merge($_GET, $decoded);
        }
    }
    return array_merge($_GET, $_POST);
};

try {
    match ($action) {
        'presets' => $sendJson([
            'php_version' => PHP_VERSION,
            'presets' => ExampleSites::all(),
        ]),

        'scan' => (static function () use ($readInput, $sendJson): never {
            $input = $readInput();
            $config = ScanConfig::fromArray($input);
            set_time_limit(clamp($config->timeoutSeconds * 4, 30, 300));

            $scanner = new LinkScanner();
            $output = $scanner->scan($config);

            $savedId = null;
            if ($config->saveSqlite) {
                $repo = new SqliteRepository();
                $savedId = $repo->saveScan($config, $output['summary'], $output['results']);
            }

            $summary = new ScanSummary(
                totalRequested: $output['summary']->totalRequested,
                totalReturned: $output['summary']->totalReturned,
                okCount: $output['summary']->okCount,
                errorCount: $output['summary']->errorCount,
                elapsed: $output['summary']->elapsed,
                averageLatencyMs: $output['summary']->averageLatencyMs,
                savedScanId: $savedId,
            );

            $sendJson([
                'meta' => [
                    'url_template' => $config->template->rawTemplate,
                    'start' => $config->start,
                    'end' => $config->end,
                    'step' => $config->step,
                    'mode' => $config->extractionMode->value,
                    'pattern' => $config->pattern,
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                'summary' => $summary->toArray(),
                'items' => array_map(static fn (LinkResult $r): array => $r->toArray(), $output['results']),
            ]);
        })(),

        'stream' => (static function () use ($readInput): never {
            $input = $readInput();
            $config = ScanConfig::fromArray($input);
            set_time_limit(clamp($config->timeoutSeconds * 4, 30, 300));

            header('Content-Type: text/event-stream; charset=utf-8');
            header('Cache-Control: no-cache, no-store');
            header('X-Accel-Buffering: no');
            header('Connection: keep-alive');

            while (ob_get_level() > 0) {
                ob_end_flush();
            }

            $emit = static function (string $event, array $data): void {
                echo "event: {$event}\n";
                echo 'data: ' . json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n\n";
                flush();
            };

            $emit('start', [
                'url_template' => $config->template->rawTemplate,
                'total' => $config->totalCount(),
                'start' => $config->start,
                'end' => $config->end,
                'php_version' => PHP_VERSION,
            ]);

            $scanner = new LinkScanner();
            $output = $scanner->scan($config, static function (LinkResult $item, int $done, int $total) use ($emit, $config): void {
                if (!$config->onlyOk || $item->isOk()) {
                    $emit('item', [
                        'done' => $done,
                        'total' => $total,
                        'item' => $item->toArray(),
                    ]);
                } else {
                    $emit('progress', [
                        'done' => $done,
                        'total' => $total,
                    ]);
                }
            });

            $savedId = null;
            if ($config->saveSqlite) {
                $repo = new SqliteRepository();
                $savedId = $repo->saveScan($config, $output['summary'], $output['results']);
            }

            $summary = new ScanSummary(
                totalRequested: $output['summary']->totalRequested,
                totalReturned: $output['summary']->totalReturned,
                okCount: $output['summary']->okCount,
                errorCount: $output['summary']->errorCount,
                elapsed: $output['summary']->elapsed,
                averageLatencyMs: $output['summary']->averageLatencyMs,
                savedScanId: $savedId,
            );

            $emit('done', [
                'meta' => [
                    'url_template' => $config->template->rawTemplate,
                    'start' => $config->start,
                    'end' => $config->end,
                    'step' => $config->step,
                    'mode' => $config->extractionMode->value,
                    'pattern' => $config->pattern,
                    'created_at' => date('Y-m-d H:i:s'),
                ],
                'summary' => $summary->toArray(),
                'items' => array_map(static fn (LinkResult $r): array => $r->toArray(), $output['results']),
            ]);
            exit;
        })(),

        'history' => (static function () use ($sendJson): never {
            $repo = new SqliteRepository();
            $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

            if ($id > 0) {
                $record = $repo->getScan($id);
                if ($record === null) {
                    $sendJson(['error' => 'Scan not found'], 404);
                }
                $sendJson($record);
            }

            $sendJson(['scans' => $repo->listScans(50)]);
        })(),

        'delete_scan' => (static function () use ($readInput, $sendJson): never {
            $input = $readInput();
            $repo = new SqliteRepository();

            if (!empty($input['all'])) {
                $repo->clearAll();
                $sendJson(['deleted' => true, 'all' => true]);
            }

            $id = (int) ($input['id'] ?? 0);
            if ($id <= 0) {
                $sendJson(['error' => 'Invalid scan id'], 400);
            }

            $sendJson(['deleted' => $repo->deleteScan($id), 'id' => $id]);
        })(),

        'export' => (static function () use ($readInput): never {
            $input = $readInput();
            $format = ExportFormat::fromInput((string) ($input['format'] ?? 'html'));

            $items = [];
            $meta = [];

            if (isset($input['scan_id']) && (int) $input['scan_id'] > 0) {
                $repo = new SqliteRepository();
                $record = $repo->getScan((int) $input['scan_id']);
                if ($record === null) {
                    http_response_code(404);
                    echo 'Scan not found';
                    exit;
                }
                $items = $record['items'];
                $meta = $record['scan'];
            } else {
                $items = is_array($input['items'] ?? null) ? $input['items'] : [];
                $meta = is_array($input['meta'] ?? null) ? $input['meta'] : [];
            }

            $exporter = new Exporter();
            $content = $exporter->render($format, $items, $meta);

            $filename = 'enlaces_' . date('Ymd_His') . '.' . $format->extension();
            header('Content-Type: ' . $format->contentType());
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Cache-Control: no-store');
            echo $content;
            exit;
        })(),

        default => $sendJson(['error' => "Unknown action: {$action}"], 400),
    };
} catch (Throwable $e) {
    if ($action === 'stream' && !headers_sent()) {
        header('Content-Type: text/event-stream; charset=utf-8');
        echo "event: error\n";
        echo 'data: ' . json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE) . "\n\n";
        exit;
    }

    $sendJson(['error' => $e->getMessage()], 400);
}
