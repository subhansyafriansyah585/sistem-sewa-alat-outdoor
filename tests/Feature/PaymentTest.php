<?php

namespace Tests\Feature;

use App\Enums\PaymentStatus;
use App\Enums\RentalStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRentals;
use Tests\TestCase;

class PaymentTest extends TestCase
{
    use CreatesRentals, RefreshDatabase;

    private function payload(array $override = []): array
    {
        return array_merge(['amount' => 40000, 'type' => 'uang_muka', 'method' => 'tunai'], $override);
    }

    public function test_uang_muka_mengubah_status_menjadi_sebagian_lalu_lunas(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10'); // total 100.000

        $this->actingAs($user)
            ->post(route('rentals.payments.store', $rental), $this->payload(['amount' => 40000]))
            ->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Sebagian, $rental->fresh()->payment_status);

        $this->actingAs($user)
            ->post(route('rentals.payments.store', $rental), $this->payload(['amount' => 60000, 'type' => 'pelunasan', 'method' => 'transfer']))
            ->assertSessionHasNoErrors();
        $this->assertSame(PaymentStatus::Lunas, $rental->fresh()->payment_status);
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_penerima_pembayaran_dan_metode_tercatat(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10');

        $this->actingAs($user)->post(route('rentals.payments.store', $rental), $this->payload(['method' => 'qris']));

        $this->assertDatabaseHas('payments', [
            'rental_id' => $rental->id, 'received_by' => $user->id, 'amount' => 40000, 'method' => 'qris', 'type' => 'uang_muka',
        ]);
    }

    public function test_pembayaran_melebihi_sisa_tagihan_ditolak(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10');

        $this->actingAs($user)
            ->post(route('rentals.payments.store', $rental), $this->payload(['amount' => 100001]))
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 0);
        $this->assertSame(PaymentStatus::BelumBayar, $rental->fresh()->payment_status);
    }

    public function test_pembayaran_ditolak_bila_sudah_lunas(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10');

        $this->actingAs($user)->post(route('rentals.payments.store', $rental), $this->payload(['amount' => 100000, 'type' => 'pelunasan']));
        $this->actingAs($user)
            ->post(route('rentals.payments.store', $rental), $this->payload(['amount' => 1000]))
            ->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('payments', 1);
    }

    public function test_jumlah_nol_negatif_atau_bukan_angka_ditolak(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10');

        foreach ([0, -5000, 'abc', ''] as $amount) {
            $this->actingAs($user)
                ->post(route('rentals.payments.store', $rental), $this->payload(['amount' => $amount]))
                ->assertSessionHasErrors('amount');
        }

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_jenis_dan_metode_tidak_valid_ditolak(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10');

        $this->actingAs($user)
            ->post(route('rentals.payments.store', $rental), $this->payload(['type' => 'cicilan', 'method' => 'kripto']))
            ->assertSessionHasErrors(['type', 'method']);
    }

    public function test_pesan_error_berbahasa_indonesia(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10');

        $this->actingAs($user)
            ->post(route('rentals.payments.store', $rental), $this->payload(['amount' => 999999]))
            ->assertSessionHasErrors(['amount' => 'Jumlah pembayaran melebihi sisa tagihan (Rp 100.000).']);
    }

    public function test_pembayaran_boleh_dicatat_pada_penyewaan_berstatus_apa_pun(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-10', RentalStatus::Dikembalikan);

        $this->actingAs($user)
            ->post(route('rentals.payments.store', $rental), $this->payload(['amount' => 100000, 'type' => 'pelunasan']))
            ->assertSessionHasNoErrors();
    }

    public function test_pelanggan_tidak_boleh_mencatat_pembayaran(): void
    {
        $rental = $this->makeRental($this->pegawai(), '2026-12-10', '2026-12-10');
        $pelanggan = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($pelanggan)
            ->post(route('rentals.payments.store', $rental), $this->payload())
            ->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $rental = $this->makeRental($this->pegawai(), '2026-12-10', '2026-12-10');

        $this->post(route('rentals.payments.store', $rental), $this->payload())
            ->assertRedirect(route('login'));
    }
}
