<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Ubah Pelanggan</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('customers.update', $customer) }}" class="bg-white shadow sm:rounded-lg p-6">
                @csrf
                @method('PUT')
                @include('customers._form')
                <div class="mt-6 flex gap-3">
                    <x-primary-button>Perbarui</x-primary-button>
                    <a href="{{ route('customers.index') }}" class="text-sm text-gray-600 self-center">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
