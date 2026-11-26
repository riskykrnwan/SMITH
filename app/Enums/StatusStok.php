<?php

namespace App\Enums;

enum StatusStok: string
{
    case Habis = 'habis';
    case Menipis = 'menipis';
    case Aman = 'aman';

    public function label(): string
    {
        return match ($this) {
            self::Habis => 'Habis',
            self::Menipis => 'Menipis',
            self::Aman => 'Aman',
        };
    }

    /** Varian x-badge: bad, warn, ok. */
    public function varianBadge(): string
    {
        return match ($this) {
            self::Habis => 'bad',
            self::Menipis => 'warn',
            self::Aman => 'ok',
        };
    }
}
