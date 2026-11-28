@php($conditions = \App\Models\Equipment::CONDITIONS)

<div class="space-y-4">
    <div>
        <x-input-label for="name" value="Nama Alat" />
        <x-text-input id="name" name="name" class="block mt-1 w-full" :value="old('name', $equipment->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="category" value="Kategori" />
        <x-text-input id="category" name="category" class="block mt-1 w-full" :value="old('category', $equipment->category)" placeholder="Tenda, Carrier, Sleeping Bag, ..." required />
        <x-input-error :messages="$errors->get('category')" class="mt-2" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <x-input-label for="stock" value="Jumlah (stok)" />
            <x-text-input id="stock" name="stock" type="number" min="0" class="block mt-1 w-full" :value="old('stock', $equipment->stock)" required />
            <x-input-error :messages="$errors->get('stock')" class="mt-2" />
        </div>
        <div>
            <x-input-label for="daily_rate" value="Tarif Sewa per Hari (Rp)" />
            <x-text-input id="daily_rate" name="daily_rate" type="number" min="0" class="block mt-1 w-full" :value="old('daily_rate', $equipment->daily_rate)" required />
            <x-input-error :messages="$errors->get('daily_rate')" class="mt-2" />
        </div>
    </div>

    <div>
        <x-input-label for="condition" value="Kondisi" />
        <select id="condition" name="condition" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">
            @foreach ($conditions as $value => $label)
                <option value="{{ $value }}" @selected(old('condition', $equipment->condition) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('condition')" class="mt-2" />
    </div>

    <label class="inline-flex items-center gap-2">
        <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $equipment->is_active))>
        <span class="text-sm text-gray-700">Aktif (bisa disewakan)</span>
    </label>
</div>
