<?php

namespace Tests\Feature;

use App\Contracts\LateFeeCalculator;
use App\Services\FlatLateFee;
use App\Services\PercentLateFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRentals;
use Tests\TestCase;

class LateFeeCalculatorTest extends TestCase
{
    use CreatesRentals, RefreshDatabase;

    public function test_percent_late_fee_memakai_persen_dari_tarif_per_hari(): void
    {
        $rental = $this->makeRental($this->pegawai(), '2026-12-10', '2026-12-10', price: 50000, qty: 2); // 100.000/hari

        $this->assertSame(20000, (new PercentLateFee(10))->calculate($rental, 2));
        $this->assertSame(0, (new PercentLateFee(10))->calculate($rental, 0));
    }

    public function test_flat_late_fee_memakai_nominal_tetap_per_hari(): void
    {
        $rental = $this->makeRental($this->pegawai(), '2026-12-10', '2026-12-10');

        $this->assertSame(75000, (new FlatLateFee(25000))->calculate($rental, 3));
        $this->assertSame(0, (new FlatLateFee(25000))->calculate($rental, 0));
    }

    public function test_implementasi_dapat_saling_menggantikan_lewat_interface(): void
    {
        $rental = $this->makeRental($this->pegawai(), '2026-12-10', '2026-12-10');

        $calculators = [new PercentLateFee(10), new FlatLateFee(25000)];

        foreach ($calculators as $calculator) {
            $this->assertInstanceOf(LateFeeCalculator::class, $calculator);
            $this->assertIsInt($calculator->calculate($rental, 1));
            $this->assertNotSame('', $calculator->label());
        }

        $this->assertNotSame($calculators[0]->calculate($rental, 1), $calculators[1]->calculate($rental, 1));
    }

    public function test_container_memilih_implementasi_dari_config(): void
    {
        config(['rental.late_fee.driver' => 'percent', 'rental.late_fee.percent' => 15]);
        $this->assertInstanceOf(PercentLateFee::class, app(LateFeeCalculator::class));

        config(['rental.late_fee.driver' => 'flat', 'rental.late_fee.flat_per_day' => 30000]);
        $this->assertInstanceOf(FlatLateFee::class, app(LateFeeCalculator::class));
    }

    public function test_pengembalian_memakai_aturan_flat_bila_dipilih(): void
    {
        config(['rental.late_fee.driver' => 'flat', 'rental.late_fee.flat_per_day' => 25000]);

        $user = $this->pegawai();
        $rental = $this->makeRental($user, now()->subDays(3)->toDateString(), now()->subDays(2)->toDateString(), \App\Enums\RentalStatus::Disewa);

        $this->actingAs($user)->post(route('rentals.return', $rental), ['conditions' => $this->conditionsFor($rental)]);

        $this->assertSame(50000, $rental->fresh()->extra_fee); // 2 hari x 25.000
    }
}
