<?php

namespace app\utils;

class ByteFormatter
{
    public static function format(float $bytes): string
    {
        $units = [
            'To' => 1099511627776,
            'Go' => 1073741824,
            'Mo' => 1048576,
            'Ko' => 1024,
        ];

        foreach ($units as $unit => $factor) {
            if ($bytes >= $factor) {
                return number_format($bytes / $factor, 2, ',', ' ') . ' ' . $unit;
            }
        }

        return number_format($bytes, 0, ',', ' ') . ' octets';
    }
}
