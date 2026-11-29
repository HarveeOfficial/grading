<?php

namespace App;

final class ScoreValue
{
    public static function scaled(string $value): int
    {
        $negative = str_starts_with($value, '-');
        $parts = explode('.', ltrim($value, '+-'), 2);
        $fraction = str_pad($parts[1] ?? '', 6, '0');
        $amount = (int) ($parts[0].$fraction);

        return $negative ? -$amount : $amount;
    }
}
