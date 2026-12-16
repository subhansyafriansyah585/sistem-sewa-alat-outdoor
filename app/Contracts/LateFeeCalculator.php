<?php

namespace App\Contracts;

use App\Models\Rental;

/**
 * Kontrak penghitung denda keterlambatan.
 * Setiap aturan denda adalah implementasi sendiri (polymorphism);
 * kode pemakai cukup bergantung pada interface ini.
 */
interface LateFeeCalculator
{
    /** Denda (rupiah) untuk penyewaan ini bila terlambat $daysLate hari. */
    public function calculate(Rental $rental, int $daysLate): int;

    /** Deskripsi aturan untuk ditampilkan ke pegawai. */
    public function label(): string;
}
