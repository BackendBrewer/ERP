<?php

namespace App\Support;

class PrintSelection
{
    public static function ids(string $value): array
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', $value)))));
    }
}
