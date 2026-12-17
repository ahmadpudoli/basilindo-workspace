<?php

namespace App\Support;

use Core\Models\TextNormalizer;

final class NameFormatter
{
    public static function normalize(?string $name): string
    {
        return TextNormalizer::normalizeWhitespace($name) ?? '';
    }

    public static function initials(?string $name, int $limit = 2, string $fallback = ''): string
    {
        $normalized = self::normalize($name);
        if ($normalized === '') {
            return $fallback;
        }

        $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = array_map(
            static fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8'),
            array_slice($words, 0, max(1, $limit)),
        );

        return implode('', $letters) ?: $fallback;
    }
}
