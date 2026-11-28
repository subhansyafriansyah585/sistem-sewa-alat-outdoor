<div class="space-y-4">
    <div>
        <x-input-label for="name" value="Nama Pelanggan" />
        <x-text-input id="name" name="name" class="block mt-1 w-full" :value="old('name', $customer->name)" required />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="phone" value="No. HP" />
        <x-text-input id="phone" name="phone" class="block mt-1 w-full" :value="old('phone', $customer->phone)" required />
        <x-input-error :messages="$errors->get('phone')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="identity_number" value="No. Identitas (KTP/Kartu Pelajar)" />
        <x-text-input id="identity_number" name="identity_number" class="block mt-1 w-full" :value="old('identity_number', $customer->identity_number)" />
        <x-input-error :messages="$errors->get('identity_number')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="address" value="Alamat" />
        <textarea id="address" name="address" rows="3" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm">{{ old('address', $customer->address) }}</textarea>
        <x-input-error :messages="$errors->get('address')" class="mt-2" />
    </div>
</div>
