<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Sistem Sewa Alat Outdoor
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-gray-500 text-sm">Total Stok Alat</h3>
                    <p class="text-3xl font-bold">
                        {{ $totalEquipment }}
                    </p>
                </div>

                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-gray-500 text-sm">Penyewaan Aktif</h3>
                    <p class="text-3xl font-bold text-blue-600">
                        {{ $activeRentals }}
                    </p>
                </div>

                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-gray-500 text-sm">Penyewaan Terlambat</h3>
                    <p class="text-3xl font-bold text-red-600">
                        {{ $lateRentals }}
                    </p>
                </div>

                <div class="bg-white p-6 rounded-lg shadow">
                    <h3 class="text-gray-500 text-sm">Pendapatan Bulan Ini</h3>
                    <p class="text-3xl font-bold text-green-600">
                        Rp{{ number_format($monthlyIncome, 0, ',', '.') }}
                    </p>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
