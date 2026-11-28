<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Data Pelanggan</h2>
            <a href="{{ route('customers.create') }}" class="px-4 py-2 bg-gray-800 text-white text-sm rounded-md">+ Tambah Pelanggan</a>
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
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau no. HP..." class="border-gray-300 rounded-md shadow-sm w-full sm:w-72">
                <x-primary-button>Cari</x-primary-button>
            </form>

            <div class="bg-white shadow sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left">
                        <tr>
                            <th class="px-4 py-3">Nama</th>
                            <th class="px-4 py-3">No. HP</th>
                            <th class="px-4 py-3">No. Identitas</th>
                            <th class="px-4 py-3">Alamat</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($customers as $customer)
                            <tr>
                                <td class="px-4 py-3">{{ $customer->name }}</td>
                                <td class="px-4 py-3">{{ $customer->phone }}</td>
                                <td class="px-4 py-3">{{ $customer->identity_number ?? '-' }}</td>
                                <td class="px-4 py-3">{{ $customer->address ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <a href="{{ route('customers.edit', $customer) }}" class="text-indigo-600">Ubah</a>
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="inline" onsubmit="return confirm('Hapus pelanggan ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="text-red-600 ml-3">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Belum ada data pelanggan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $customers->links() }}
        </div>
    </div>
</x-app-layout>
