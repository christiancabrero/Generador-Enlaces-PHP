<?php

declare(strict_types=1);

namespace App\Service;

use App\Config\ExportFormat;

/**
 * Generates clean, XSS-safe exports in HTML, JSON, CSV, and Markdown formats.
 */
final class Exporter
{
    /**
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $meta
     */
    public function render(ExportFormat $format, array $items, array $meta = []): string
    {
        return match ($format) {
            ExportFormat::Html => $this->toHtml($items, $meta),
            ExportFormat::Json => $this->toJson($items, $meta),
            ExportFormat::Csv => $this->toCsv($items),
            ExportFormat::Markdown => $this->toMarkdown($items, $meta),
        };
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $meta
     */
    private function toHtml(array $items, array $meta): string
    {
        $esc = static fn (mixed $v): string => htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $template = $esc($meta['url_template'] ?? 'Generador de Enlaces PHP 8.6');
        $date = $esc($meta['created_at'] ?? date('Y-m-d H:i:s'));
        $count = count($items);

        $rows = '';
        foreach ($items as $item) {
            $idx = $esc($item['index'] ?? '');
            $code = (int) ($item['status_code'] ?? 0);
            $badgeClass = $code >= 200 && $code < 300 ? 'ok' : 'err';
            $title = $esc(($item['title'] ?? '') !== '' ? $item['title'] : '(Sin título)');
            $url = $esc($item['url'] ?? '');
            $ms = $esc($item['duration_ms'] ?? 0);
            $rows .= <<<HTML
            <tr>
                <td class="mono">#{$idx}</td>
                <td><span class="badge {$badgeClass}">{$code}</span></td>
                <td><strong>{$title}</strong></td>
                <td><a href="{$url}" target="_blank" rel="noopener noreferrer">{$url}</a></td>
                <td class="mono">{$ms} ms</td>
            </tr>
            HTML . "\n";
        }

        return <<<HTML
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Enlaces Generados — {$template}</title>
            <style>
                body { font-family: system-ui, -apple-system, sans-serif; background: #09090b; color: #f4f4f5; margin: 0; padding: 2rem; }
                .wrap { max-width: 1100px; margin: 0 auto; }
                h1 { margin: 0 0 .25rem; font-size: 1.5rem; }
                .meta { color: #a1a1aa; font-size: .9rem; margin-bottom: 1.5rem; }
                table { width: 100%; border-collapse: collapse; background: #111114; border: 1px solid #27272a; border-radius: 12px; overflow: hidden; }
                th, td { padding: .75rem 1rem; text-align: left; border-bottom: 1px solid #27272a; font-size: .9rem; }
                th { background: #18181b; color: #a1a1aa; text-transform: uppercase; font-size: .75rem; letter-spacing: .05em; }
                a { color: #f87171; text-decoration: none; word-break: break-all; }
                a:hover { text-decoration: underline; }
                .mono { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; white-space: nowrap; }
                .badge { display: inline-block; padding: .15rem .5rem; border-radius: 999px; font-weight: 600; font-size: .75rem; }
                .badge.ok { background: rgba(34,197,94,.18); color: #4ade80; }
                .badge.err { background: rgba(239,68,68,.18); color: #f87171; }
            </style>
        </head>
        <body>
            <div class="wrap">
                <h1>Enlaces Generados ({$count})</h1>
                <div class="meta">Plantilla: <code>{$template}</code> · Fecha: {$date} · Generador de Enlaces PHP 8.6</div>
                <table>
                    <thead>
                        <tr><th>ID</th><th>HTTP</th><th>Título</th><th>URL</th><th>Latencia</th></tr>
                    </thead>
                    <tbody>
                        {$rows}
                    </tbody>
                </table>
            </div>
        </body>
        </html>
        HTML;
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $meta
     */
    private function toJson(array $items, array $meta): string
    {
        return (string) json_encode(
            [
                'generator' => 'Generador-Enlaces-PHP',
                'php_version' => PHP_VERSION,
                'exported_at' => date(DATE_ATOM),
                'meta' => $meta,
                'count' => count($items),
                'items' => $items,
            ],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }

    /**
     * @param list<array<string, mixed>> $items
     */
    private function toCsv(array $items): string
    {
        $fp = fopen('php://temp', 'r+');
        if ($fp === false) {
            return '';
        }

        // UTF-8 BOM for seamless Excel compatibility
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, ['ID', 'HTTP Status', 'Title', 'URL', 'Final URL', 'Latency (ms)', 'Error'], ',', '"', '');

        foreach ($items as $item) {
            fputcsv($fp, [
                (string) ($item['index'] ?? ''),
                (string) ($item['status_code'] ?? ''),
                (string) ($item['title'] ?? ''),
                (string) ($item['url'] ?? ''),
                (string) ($item['final_url'] ?? $item['url'] ?? ''),
                (string) ($item['duration_ms'] ?? ''),
                (string) ($item['error'] ?? ''),
            ], ',', '"', '');
        }

        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);

        return $csv;
    }

    /**
     * @param list<array<string, mixed>> $items
     * @param array<string, mixed> $meta
     */
    private function toMarkdown(array $items, array $meta): string
    {
        $template = (string) ($meta['url_template'] ?? '');
        $lines = [
            '# Enlaces Generados',
            '',
            '- **Plantilla / Template:** `' . $template . '`',
            '- **Fecha / Date:** ' . ($meta['created_at'] ?? date('Y-m-d H:i:s')),
            '- **Total:** ' . count($items),
            '',
            '| ID | HTTP | Título | URL | Latencia |',
            '|---:|:---:|---|---|---:|',
        ];

        foreach ($items as $item) {
            $id = (string) ($item['index'] ?? '');
            $status = (string) ($item['status_code'] ?? '');
            $title = str_replace('|', '\\|', (string) (($item['title'] ?? '') !== '' ? $item['title'] : '—'));
            $url = (string) ($item['url'] ?? '');
            $ms = (string) ($item['duration_ms'] ?? '0') . ' ms';
            $lines[] = "| `{$id}` | {$status} | {$title} | [{$url}]({$url}) | {$ms} |";
        }

        return implode("\n", $lines) . "\n";
    }
}
