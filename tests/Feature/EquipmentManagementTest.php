<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Equipment;
use App\Models\Rental;
use App\Models\RentalItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EquipmentManagementTest extends TestCase
{
    use RefreshDatabase;

    private function pegawai(): User
    {
        return User::factory()->create(['role' => 'pegawai']);
    }

    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Tenda Dome 4P',
            'category' => 'Tenda',
            'stock' => 5,
            'condition' => 'baik',
            'daily_rate' => 75000,
            'is_active' => 1,
        ], $override);
    }

    public function test_pegawai_dapat_melihat_daftar_alat(): void
    {
        Equipment::factory()->create(['name' => 'Carrier 60L']);

        $this->actingAs($this->pegawai())
            ->get(route('equipment.index'))
            ->assertOk()
            ->assertSee('Carrier 60L');
    }

    public function test_pelanggan_tidak_boleh_mengelola_alat(): void
    {
        $user = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($user)->get(route('equipment.index'))->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('equipment.index'))->assertRedirect(route('login'));
    }

    public function test_pegawai_dapat_menambah_alat(): void
    {
        $this->actingAs($this->pegawai())
            ->post(route('equipment.store'), $this->payload())
            ->assertRedirect(route('equipment.index'));

        $this->assertDatabaseHas('equipment', ['name' => 'Tenda Dome 4P', 'stock' => 5]);
    }

    public function test_stok_negatif_ditolak(): void
    {
        $this->actingAs($this->pegawai())
            ->post(route('equipment.store'), $this->payload(['stock' => -1]))
            ->assertSessionHasErrors('stock');

        $this->assertDatabaseCount('equipment', 0);
    }

    public function test_pegawai_dapat_mengubah_alat(): void
    {
        $item = Equipment::factory()->create();

        $this->actingAs($this->pegawai())
            ->put(route('equipment.update', $item), $this->payload(['name' => 'Nama Baru']))
            ->assertRedirect(route('equipment.index'));

        $this->assertDatabaseHas('equipment', ['id' => $item->id, 'name' => 'Nama Baru']);
    }

    public function test_alat_dapat_dihapus_bila_belum_pernah_disewa(): void
    {
        $item = Equipment::factory()->create();

        $this->actingAs($this->pegawai())
            ->delete(route('equipment.destroy', $item))
            ->assertRedirect(route('equipment.index'));

        $this->assertDatabaseMissing('equipment', ['id' => $item->id]);
    }

    public function test_alat_yang_pernah_disewa_tidak_boleh_dihapus(): void
    {
        $user = $this->pegawai();
        $item = Equipment::factory()->create();
        $rental = Rental::create([
            'invoice_number' => 'RNT-TEST-0001',
            'customer_id' => Customer::factory()->create()->id,
            'created_by' => $user->id,
            'start_date' => '2026-12-01',
            'due_date' => '2026-12-02',
        ]);
        RentalItem::create(['rental_id' => $rental->id, 'equipment_id' => $item->id, 'quantity' => 1, 'unit_price' => 1000]);

        $this->actingAs($user)
            ->delete(route('equipment.destroy', $item))
            ->assertSessionHasErrors('delete');

        $this->assertDatabaseHas('equipment', ['id' => $item->id]);
    }

    public function test_pencarian_berdasarkan_nama(): void
    {
        Equipment::factory()->create(['name' => 'Kompor Portable']);
        Equipment::factory()->create(['name' => 'Matras Gulung']);

        $this->actingAs($this->pegawai())
            ->get(route('equipment.index', ['q' => 'Kompor']))
            ->assertSee('Kompor Portable')
            ->assertDontSee('Matras Gulung');
    }
}
