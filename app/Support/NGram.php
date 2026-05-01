<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Class for creating n-grams.
 */
final class NGram
{
    /**
     * Creates a new n-gram.
     *
     * @param string $text Text to tur into n-gram.
     * @param integer $n n-gram length.
     * @return array The n-gram.
     */
    public static function make(string $text, int $n = 3): array
    {
        $text = preg_replace('/\s+/', '', $text) |> strtolower(...);
        $len = strlen($text);

        $grams = [];

        for ($i = 0; $i <= $len - $n; $i++) {
            $grams[] = mb_substr($text, $i, $n, 'UTF-8');
        }

        return array_unique($grams) |> array_values(...);
    }
}