<?php

namespace Tests\Feature;

use App\Enums\RentalStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRentals;
use Tests\TestCase;

class PickupRentalTest extends TestCase
{
    use CreatesRentals, RefreshDatabase;

    public function test_pengambilan_mencatat_kondisi_awal_dan_mengubah_status_menjadi_disewa(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-12');
        $item = $rental->items->first();

        $this->actingAs($user)
            ->post(route('rentals.pickup', $rental), ['conditions' => [$item->id => 'rusak_ringan']])
            ->assertSessionHasNoErrors();

        $this->assertSame(RentalStatus::Disewa, $rental->fresh()->status);
        $this->assertSame('rusak_ringan', $item->fresh()->condition_out);
        $this->assertDatabaseHas('rental_status_logs', [
            'rental_id' => $rental->id, 'status' => 'disewa', 'changed_by' => $user->id,
        ]);
    }

    public function test_pengambilan_ditolak_bila_kondisi_tidak_lengkap_atau_tidak_valid(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-12');
        $item = $rental->items->first();

        $this->actingAs($user)
            ->post(route('rentals.pickup', $rental), [])
            ->assertSessionHasErrors('conditions');

        $this->actingAs($user)
            ->post(route('rentals.pickup', $rental), ['conditions' => [$item->id => 'hilang']])
            ->assertSessionHasErrors('conditions.'.$item->id);

        $this->assertSame(RentalStatus::Dipesan, $rental->fresh()->status);
    }

    public function test_pengambilan_hanya_untuk_penyewaan_berstatus_dipesan(): void
    {
        $user = $this->pegawai();
        $rental = $this->makeRental($user, '2026-12-10', '2026-12-12', RentalStatus::Disewa);

        $this->actingAs($user)
            ->post(route('rentals.pickup', $rental), ['conditions' => $this->conditionsFor($rental)])
            ->assertSessionHasErrors('rental');

        $this->assertDatabaseCount('rental_status_logs', 0);
    }

    public function test_pelanggan_tidak_boleh_mengambil_alat(): void
    {
        $rental = $this->makeRental($this->pegawai(), '2026-12-10', '2026-12-12');
        $pelanggan = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($pelanggan)
            ->post(route('rentals.pickup', $rental), ['conditions' => $this->conditionsFor($rental)])
            ->assertForbidden();
    }
}
