<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case BelumBayar = 'belum_bayar';
    case Sebagian = 'sebagian';
    case Lunas = 'lunas';

    public function label(): string
    {
        return match ($this) {
            self::BelumBayar => 'Belum Bayar',
            self::Sebagian => 'Sebagian',
            self::Lunas => 'Lunas',
        };
    }

    public static function fromAmounts(int $paid, int $total): self
    {
        if ($paid <= 0) {
            return self::BelumBayar;
        }

        return ($total > 0 && $paid >= $total) ? self::Lunas : self::Sebagian;
    }
}
