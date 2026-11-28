<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private function pemilik(): User
    {
        return User::factory()->create(['role' => 'pemilik']);
    }

    public function test_pelanggan_tidak_boleh_membuka_data_pelanggan(): void
    {
        $user = User::factory()->create(['role' => 'pelanggan']);

        $this->actingAs($user)->get(route('customers.index'))->assertForbidden();
    }

    public function test_dapat_menambah_pelanggan(): void
    {
        $this->actingAs($this->pemilik())
            ->post(route('customers.store'), ['name' => 'Budi', 'phone' => '081234567890'])
            ->assertRedirect(route('customers.index'));

        $this->assertDatabaseHas('customers', ['name' => 'Budi', 'phone' => '081234567890']);
    }

    public function test_nama_dan_hp_wajib_diisi(): void
    {
        $this->actingAs($this->pemilik())
            ->post(route('customers.store'), [])
            ->assertSessionHasErrors(['name', 'phone']);
    }

    public function test_dapat_mengubah_dan_menghapus_pelanggan(): void
    {
        $user = $this->pemilik();
        $customer = Customer::factory()->create();

        $this->actingAs($user)
            ->put(route('customers.update', $customer), ['name' => 'Nama Baru', 'phone' => '0800000000'])
            ->assertRedirect(route('customers.index'));
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'Nama Baru']);

        $this->actingAs($user)->delete(route('customers.destroy', $customer));
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }
}
