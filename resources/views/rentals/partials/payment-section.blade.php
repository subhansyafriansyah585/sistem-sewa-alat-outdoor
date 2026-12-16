{{--
    Bagian pembayaran, pengambilan, dan pengembalian (Modul B).
    Dipakai di rentals/show.blade.php (di bawah komentar Bagian pembayaran) dengan:
        @include('rentals.partials.payment-section', ['rental' => $rental])
    Pesan sukses (session status) dan error ditampilkan di sini; jangan ditampilkan dobel di halaman detail.
--}}
@php
    $rental->loadMissing(['items.equipment', 'payments.receiver']);
    $paid = $rental->paidTotal();
    $remaining = max(0, $rental->total_price - $paid);
    $returnService = app(\App\Services\RentalReturnService::class);
    $canPickup = $rental->status === \App\Enums\RentalStatus::Dipesan;
    $canReturn = in_array($rental->status, [\App\Enums\RentalStatus::Disewa, \App\Enums\RentalStatus::Terlambat], true);
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp

<div class="space-y-6">
    @if (session('status'))
        <div class="p-3 bg-green-100 text-green-800 rounded">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="p-3 bg-red-100 text-red-800 rounded">
            <ul class="list-disc ms-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Ringkasan pembayaran --}}
    <div class="bg-white shadow sm:rounded-lg p-6">
        <h3 class="font-semibold text-lg mb-4">Pembayaran</h3>
        <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm mb-4">
            <div><dt class="text-gray-500">Total tagihan</dt><dd class="font-semibold">{{ $rp($rental->total_price) }}</dd></div>
            <div><dt class="text-gray-500">Sudah dibayar</dt><dd class="font-semibold">{{ $rp($paid) }}</dd></div>
            <div><dt class="text-gray-500">Sisa</dt><dd class="font-semibold">{{ $rp($remaining) }}</dd></div>
            <div><dt class="text-gray-500">Status</dt><dd class="font-semibold">{{ $rental->payment_status->label() }}</dd></div>
        </dl>

        <div class="overflow-x-auto mb-4">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left">
                    <tr>
                        <th class="px-3 py-2">Tanggal</th>
                        <th class="px-3 py-2">Jenis</th>
                        <th class="px-3 py-2">Metode</th>
                        <th class="px-3 py-2">Jumlah</th>
                        <th class="px-3 py-2">Diterima oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($rental->payments->sortBy('paid_at') as $payment)
                        <tr>
                            <td class="px-3 py-2">{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                            <td class="px-3 py-2">{{ config('rental.payment_types.'.$payment->type, $payment->type) }}</td>
                            <td class="px-3 py-2">{{ config('rental.payment_methods.'.$payment->method, $payment->method) }}</td>
                            <td class="px-3 py-2">{{ $rp($payment->amount) }}</td>
                            <td class="px-3 py-2">{{ $payment->receiver->name ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($remaining > 0)
            <form method="POST" action="{{ route('rentals.payments.store', $rental) }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                @csrf
                <div>
                    <label class="block text-sm text-gray-700">Jumlah (Rp)</label>
                    <input type="number" name="amount" min="1" max="{{ $remaining }}" value="{{ old('amount') }}" required class="border-gray-300 rounded-md shadow-sm w-full">
                </div>
                <div>
                    <label class="block text-sm text-gray-700">Jenis</label>
                    <select name="type" class="border-gray-300 rounded-md shadow-sm w-full">
                        @foreach (config('rental.payment_types') as $value => $label)
                            <option value="{{ $value }}" @selected(old('type') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm text-gray-700">Metode</label>
                    <select name="method" class="border-gray-300 rounded-md shadow-sm w-full">
                        @foreach (config('rental.payment_methods') as $value => $label)
                            <option value="{{ $value }}" @selected(old('method') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <x-primary-button>Catat Pembayaran</x-primary-button>
            </form>
        @endif
    </div>

    {{-- Ambil alat --}}
    @if ($canPickup)
        <div class="bg-white shadow sm:rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-4">Ambil Alat</h3>
            <form method="POST" action="{{ route('rentals.pickup', $rental) }}" class="space-y-3">
                @csrf
                @foreach ($rental->items as $item)
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm">{{ $item->equipment->name }} &times; {{ $item->quantity }}</span>
                        <select name="conditions[{{ $item->id }}]" class="border-gray-300 rounded-md shadow-sm">
                            @foreach (\App\Models\Equipment::CONDITIONS as $value => $label)
                                <option value="{{ $value }}" @selected(old("conditions.{$item->id}", 'baik') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <x-primary-button>Konfirmasi Pengambilan</x-primary-button>
            </form>
        </div>
    @endif

    {{-- Kembalikan alat --}}
    @if ($canReturn)
        <div class="bg-white shadow sm:rounded-lg p-6">
            <h3 class="font-semibold text-lg mb-2">Kembalikan Alat</h3>
            @if ($returnService->lateDays($rental) > 0)
                <p class="p-3 mb-4 bg-yellow-100 text-yellow-800 rounded text-sm">
                    Terlambat {{ $returnService->lateDays($rental) }} hari. Denda otomatis
                    ({{ $returnService->lateFeeRule() }}): {{ $rp($returnService->estimateLateFee($rental)) }}.
                </p>
            @endif
            <form method="POST" action="{{ route('rentals.return', $rental) }}" class="space-y-3">
                @csrf
                @foreach ($rental->items as $item)
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm">
                            {{ $item->equipment->name }} &times; {{ $item->quantity }}
                            <span class="text-gray-500">(saat diambil: {{ \App\Models\Equipment::CONDITIONS[$item->condition_out] ?? '-' }})</span>
                        </span>
                        <select name="conditions[{{ $item->id }}]" class="border-gray-300 rounded-md shadow-sm">
                            @foreach (\App\Services\RentalReturnService::RETURN_CONDITIONS as $value => $label)
                                <option value="{{ $value }}" @selected(old("conditions.{$item->id}", 'baik') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
                <div>
                    <label class="block text-sm text-gray-700">Biaya kerusakan/kehilangan (Rp, opsional)</label>
                    <input type="number" name="damage_fee" min="0" value="{{ old('damage_fee', 0) }}" class="border-gray-300 rounded-md shadow-sm w-full sm:w-64">
                </div>
                <x-primary-button>Konfirmasi Pengembalian</x-primary-button>
            </form>
        </div>
    @endif
</div>
