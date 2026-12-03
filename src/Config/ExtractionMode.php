<?php

declare(strict_types=1);

namespace App\Config;

enum ExtractionMode: string
{
    case Auto = 'auto';
    case Css = 'css';
    case Regex = 'regex';
    case Json = 'json';

    public static function fromInput(string $value): self
    {
        return self::tryFrom(strtolower(trim($value))) ?? self::Auto;
    }
}
