<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Data Alat Outdoor</h2>
            <a href="{{ route('equipment.create') }}" class="px-4 py-2 bg-gray-800 text-white text-sm rounded-md">+ Tambah Alat</a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('status'))
                <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
            @endif
            @error('delete')
                <div class="p-3 bg-red-100 text-red-800 rounded">{{ $message }}</div>
            @enderror

            <form method="GET" class="flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau kategori..." class="border-gray-300 rounded-md shadow-sm w-full sm:w-72">
                <x-primary-button>Cari</x-primary-button>
            </form>

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left">
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Stok</th>
                            <th class="px-4 py-3">Kondisi</th>
                            <th class="px-4 py-3">Tarif/Hari</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($equipment as $item)
                            <tr>
                                <td class="px-4 py-3">{{ $item->name }}</td>
                                <td class="px-4 py-3">{{ $item->category }}</td>
                                <td class="px-4 py-3">{{ $item->stock }}</td>
                                <td class="px-4 py-3">{{ \App\Models\Equipment::CONDITIONS[$item->condition] ?? $item->condition }}</td>
                                <td class="px-4 py-3">Rp {{ number_format($item->daily_rate, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <a href="{{ route('equipment.edit', $item) }}" class="text-indigo-600">Ubah</a>
                                    <form method="POST" action="{{ route('equipment.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus alat ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-600 ml-3">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500">Belum ada data alat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $equipment->links() }}
        </div>
    </div>
</x-app-layout>
