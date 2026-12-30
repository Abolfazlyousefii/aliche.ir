<?php

namespace App\Support;

class UnionKeywords
{
    public static function normalize(mixed $value): mixed
    {
        if ($value === null) return null;
        if (! is_string($value)) return $value; // Leave invalid input to validation.
        return collect(preg_split('/[,،;؛\r\n]+/u', $value))
            ->map(fn ($part) => trim($part))->filter(fn ($part) => $part !== '')
            ->unique()->implode(', ');
    }
}
