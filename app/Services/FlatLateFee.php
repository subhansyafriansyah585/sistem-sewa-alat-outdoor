<?php

namespace App\Services;

use App\Contracts\LateFeeCalculator;
use App\Models\Rental;

/** Denda = nominal tetap per hari x hari terlambat. */
class FlatLateFee implements LateFeeCalculator
{
    public function __construct(private readonly int $perDay = 25000)
    {
    }

    public function calculate(Rental $rental, int $daysLate): int
    {
        return $daysLate <= 0 ? 0 : $this->perDay * $daysLate;
    }

    public function label(): string
    {
        return 'Rp '.number_format($this->perDay, 0, ',', '.').' per hari';
    }
}
