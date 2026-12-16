<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Sistem Sewa Alat Outdoor
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

            <!-- Sambutan -->
            <div class="mb-6">
                <h3 class="text-2xl font-bold text-gray-800">
                    Selamat Datang!
                </h3>
                <p class="text-gray-600 mt-1">
                    Ringkasan informasi penyewaan alat outdoor.
                </p>
            </div>

            <!-- Ringkasan Statistik -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">

                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <p class="text-sm text-gray-500">Total Stok Alat</p>
                    <h3 class="text-3xl font-bold text-gray-800 mt-2">
                        {{ number_format($totalEquipment) }}
                    </h3>
                </div>

                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <p class="text-sm text-gray-500">Sedang Disewa</p>
                    <h3 class="text-3xl font-bold text-blue-600 mt-2">
                        {{ number_format($activeRentals) }}
                    </h3>
                </div>

                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <p class="text-sm text-gray-500">Penyewaan Terlambat</p>
                    <h3 class="text-3xl font-bold text-red-600 mt-2">
                        {{ number_format($lateRentals) }}
                    </h3>
                </div>

                <div class="bg-white p-6 rounded-lg shadow-sm">
                    <p class="text-sm text-gray-500">Pendapatan Bulan Ini</p>
                    <h3 class="text-2xl font-bold text-green-600 mt-2">
                        Rp {{ number_format($monthlyIncome, 0, ',', '.') }}
                    </h3>
                </div>

            </div>

            <!-- Informasi Sistem -->
            <div class="mt-8 bg-white p-6 rounded-lg shadow-sm">
                <h3 class="text-lg font-semibold text-gray-800">
                    Informasi Sistem
                </h3>

                <p class="text-gray-600 mt-2">
                    Anda masuk sebagai:
                    <span class="font-semibold">
                        {{ ucfirst($role ?? auth()->user()->role ?? 'Pengguna') }}
                    </span>
                </p>

                <p class="text-gray-500 text-sm mt-2">
                    Gunakan menu navigasi untuk mengelola data alat,
                    pelanggan, dan penyewaan.
                </p>
            </div>

        </div>
    </div>
</x-app-layout>
