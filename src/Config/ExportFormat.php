<?php

declare(strict_types=1);

namespace App\Config;

enum ExportFormat: string
{
    case Html = 'html';
    case Json = 'json';
    case Csv = 'csv';
    case Markdown = 'markdown';

    public static function fromInput(string $value): self
    {
        return self::tryFrom(strtolower(trim($value))) ?? self::Html;
    }

    public function contentType(): string
    {
        return match ($this) {
            self::Html => 'text/html; charset=utf-8',
            self::Json => 'application/json; charset=utf-8',
            self::Csv => 'text/csv; charset=utf-8',
            self::Markdown => 'text/markdown; charset=utf-8',
        };
    }

    public function extension(): string
    {
        return match ($this) {
            self::Html => 'html',
            self::Json => 'json',
            self::Csv => 'csv',
            self::Markdown => 'md',
        };
    }
}
