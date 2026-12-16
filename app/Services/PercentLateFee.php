<?php

namespace App\Services;

use App\Contracts\LateFeeCalculator;
use App\Models\Rental;

/** Denda = persen x tarif sewa per hari (semua item) x hari terlambat. */
class PercentLateFee implements LateFeeCalculator
{
    public function __construct(private readonly int $percent = 10)
    {
    }

    public function calculate(Rental $rental, int $daysLate): int
    {
        if ($daysLate <= 0) {
            return 0;
        }

        $perDay = $rental->items()->get()
            ->sum(fn ($item) => $item->unit_price * $item->quantity);

        return (int) round($perDay * $this->percent / 100 * $daysLate);
    }

    public function label(): string
    {
        return "{$this->percent}% dari tarif sewa per hari";
    }
}
