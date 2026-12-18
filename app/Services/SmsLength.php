<?php

namespace App\Services;

final class SmsLength
{
    private const BASIC = '@£$¥èéùìòÇ'."\n".'Øø'."\r".'ÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&\'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà';

    private const EXTENDED = "^{}\\[~]|€\f";

    public static function measure(string $message): array
    {
        $units = [];
        foreach (mb_str_split($message) as $character) {
            if (! str_contains(self::BASIC, $character) && ! str_contains(self::EXTENDED, $character)) {
                $units = array_map(fn ($char) => strlen(mb_convert_encoding($char, 'UTF-16BE', 'UTF-8')) / 2, mb_str_split($message));
                return self::segments($units, 70, 67, 'Unicode');
            }
            $units[] = str_contains(self::EXTENDED, $character) ? 2 : 1;
        }
        return self::segments($units, 160, 153, 'GSM-7');
    }

    private static function segments(array $units, int $single, int $multi, string $encoding): array
    {
        $length = array_sum($units);
        if ($length <= $single) {
            return ['encoding' => $encoding, 'units' => $length, 'segments' => (int) ($length > 0), 'remaining' => $single - $length];
        }
        $segments = 1;
        $used = 0;
        foreach ($units as $size) {
            if ($used + $size > $multi) {
                $segments++;
                $used = 0;
            }
            $used += $size;
        }
        return ['encoding' => $encoding, 'units' => $length, 'segments' => $segments, 'remaining' => $multi - $used];
    }
}
