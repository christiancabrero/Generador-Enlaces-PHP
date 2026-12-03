<?php

declare(strict_types=1);

namespace App\Storage;

use App\Model\LinkResult;
use App\Model\ScanConfig;
use App\Model\ScanSummary;
use PDO;

/**
 * SQLite persistence layer fulfilling the long-awaited database mode from v1.
 * Automatically creates data/enlaces.sqlite and initializes schema on first use.
 */
final class SqliteRepository
{
    private PDO $pdo;

    public function __construct(?string $dbPath = null)
    {
        $path = $dbPath ?? dirname(__DIR__, 2) . '/data/enlaces.sqlite';
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->pdo = new PDO('sqlite:' . $path, options: [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $this->pdo->exec('PRAGMA foreign_keys = ON;');
        $this->pdo->exec('PRAGMA journal_mode = WAL;');
        $this->migrate();
    }

    private function migrate(): void
    {
        $this->pdo->exec(<<<'SQL'
            CREATE TABLE IF NOT EXISTS scans (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                url_template TEXT NOT NULL,
                start_index INTEGER NOT NULL,
                end_index INTEGER NOT NULL,
                step INTEGER NOT NULL DEFAULT 1,
                extraction_mode TEXT NOT NULL,
                pattern TEXT NOT NULL DEFAULT '',
                total_requested INTEGER NOT NULL,
                ok_count INTEGER NOT NULL,
                error_count INTEGER NOT NULL,
                elapsed_ms REAL NOT NULL,
                created_at TEXT NOT NULL
            );

            CREATE TABLE IF NOT EXISTS links (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                scan_id INTEGER NOT NULL,
                item_index INTEGER NOT NULL,
                url TEXT NOT NULL,
                final_url TEXT NOT NULL,
                status_code INTEGER NOT NULL,
                title TEXT NOT NULL,
                snippet TEXT NOT NULL DEFAULT '',
                content_type TEXT NOT NULL DEFAULT '',
                duration_ms REAL NOT NULL DEFAULT 0,
                error TEXT,
                FOREIGN KEY (scan_id) REFERENCES scans(id) ON DELETE CASCADE
            );

            CREATE INDEX IF NOT EXISTS idx_links_scan_id ON links(scan_id);
        SQL);
    }

    /**
     * @param list<LinkResult> $results
     */
    public function saveScan(ScanConfig $config, ScanSummary $summary, array $results): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare(<<<'SQL'
                INSERT INTO scans (
                    url_template, start_index, end_index, step, extraction_mode,
                    pattern, total_requested, ok_count, error_count, elapsed_ms, created_at
                ) VALUES (
                    :url_template, :start_index, :end_index, :step, :extraction_mode,
                    :pattern, :total_requested, :ok_count, :error_count, :elapsed_ms, :created_at
                )
            SQL);

            $stmt->execute([
                ':url_template' => $config->template->rawTemplate,
                ':start_index' => $config->start,
                ':end_index' => $config->end,
                ':step' => $config->step,
                ':extraction_mode' => $config->extractionMode->value,
                ':pattern' => $config->pattern,
                ':total_requested' => $summary->totalRequested,
                ':ok_count' => $summary->okCount,
                ':error_count' => $summary->errorCount,
                ':elapsed_ms' => $summary->elapsedMs(),
                ':created_at' => date('Y-m-d H:i:s'),
            ]);

            $scanId = (int) $this->pdo->lastInsertId();

            $linkStmt = $this->pdo->prepare(<<<'SQL'
                INSERT INTO links (
                    scan_id, item_index, url, final_url, status_code,
                    title, snippet, content_type, duration_ms, error
                ) VALUES (
                    :scan_id, :item_index, :url, :final_url, :status_code,
                    :title, :snippet, :content_type, :duration_ms, :error
                )
            SQL);

            foreach ($results as $r) {
                $linkStmt->execute([
                    ':scan_id' => $scanId,
                    ':item_index' => $r->index,
                    ':url' => $r->url,
                    ':final_url' => $r->finalUrl,
                    ':status_code' => $r->statusCode,
                    ':title' => $r->title,
                    ':snippet' => $r->snippet,
                    ':content_type' => $r->contentType,
                    ':duration_ms' => $r->durationMs(),
                    ':error' => $r->error,
                ]);
            }

            $this->pdo->commit();
            return $scanId;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listScans(int $limit = 50): array
    {
        $limit = clamp($limit, 1, 200);
        $stmt = $this->pdo->prepare(
            'SELECT * FROM scans ORDER BY id DESC LIMIT :limit'
        );
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        /** @var list<array<string, mixed>> */
        return $stmt->fetchAll();
    }

    /**
     * @return null|array{scan: array<string, mixed>, items: list<array<string, mixed>>}
     */
    public function getScan(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM scans WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $scan = $stmt->fetch();
        if (!is_array($scan)) {
            return null;
        }

        $linksStmt = $this->pdo->prepare(
            'SELECT item_index AS "index", url, final_url, status_code, title, snippet, content_type, duration_ms, error
             FROM links WHERE scan_id = :id ORDER BY id ASC'
        );
        $linksStmt->execute([':id' => $id]);
        $rows = $linksStmt->fetchAll();

        $items = array_map(static function (array $row): array {
            $code = (int) $row['status_code'];
            $row['index'] = (int) $row['index'];
            $row['status_code'] = $code;
            $row['duration_ms'] = (float) $row['duration_ms'];
            $row['ok'] = $row['error'] === null && $code >= 200 && $code < 300;
            return $row;
        }, $rows);

        return ['scan' => $scan, 'items' => $items];
    }

    public function deleteScan(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM scans WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function clearAll(): void
    {
        $this->pdo->exec('DELETE FROM scans;');
    }
}
