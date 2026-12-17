<?php

namespace Core\Models;

final class TextNormalizer
{
    public static function normalizeWhitespace(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = preg_replace('/[\p{Z}\s]+/u', ' ', $value);

        return trim($normalized ?? $value);
    }
}
