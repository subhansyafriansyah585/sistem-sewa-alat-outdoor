<?php

namespace App\Enums;

enum RentalStatus: string
{
    case Dipesan = 'dipesan';
    case Disewa = 'disewa';
    case Dikembalikan = 'dikembalikan';
    case Terlambat = 'terlambat';

    public function label(): string
    {
        return match ($this) {
            self::Dipesan => 'Dipesan',
            self::Disewa => 'Disewa',
            self::Dikembalikan => 'Dikembalikan',
            self::Terlambat => 'Terlambat',
        };
    }

    /** Aturan urutan status: tidak boleh mundur. */
    public function canMoveTo(self $next): bool
    {
        return match ($this) {
            self::Dipesan => $next === self::Disewa,
            self::Disewa => in_array($next, [self::Dikembalikan, self::Terlambat], true),
            self::Terlambat => $next === self::Dikembalikan,
            self::Dikembalikan => false,
        };
    }

    /** Apakah alat pada penyewaan ini masih memakai stok? */
    public function occupiesStock(): bool
    {
        return $this !== self::Dikembalikan;
    }

    /** @return string[] nilai status yang memakai stok */
    public static function occupyingValues(): array
    {
        return collect(self::cases())
            ->filter(fn (self $s) => $s->occupiesStock())
            ->map(fn (self $s) => $s->value)
            ->values()
            ->all();
    }
}
