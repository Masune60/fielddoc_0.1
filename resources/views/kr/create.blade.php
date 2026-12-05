<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tambah Kontrak Rinci (KR)</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form action="{{ route('kr.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <x-input-label for="khs_id" value="KHS Induk" />
                        <select id="khs_id" name="khs_id" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="">Pilih KHS Induk</option>
                            @foreach ($khsList as $khs)
                                <option value="{{ $khs->id }}" {{ old('khs_id', $selectedKhsId) == $khs->id ? 'selected' : '' }}>{{ $khs->nomor_khs }} - {{ $khs->judul_kontrak }}</option>
                            @endforeach
                        </select>
                        @error('khs_id')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <x-input-label for="nomor_kr" value="Nomor KR" />
                        <x-text-input id="nomor_kr" class="block mt-1 w-full" type="text" name="nomor_kr" :value="old('nomor_kr')" required />
                        @error('nomor_kr')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <x-input-label for="spesifikasi_teknis" value="Spesifikasi Teknis" />
                        <textarea id="spesifikasi_teknis" name="spesifikasi_teknis" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" rows="3">{{ old('spesifikasi_teknis') }}</textarea>
                    </div>
                    <div>
                        <x-input-label for="syarat_apd_k3" value="Syarat APD K3" />
                        <textarea id="syarat_apd_k3" name="syarat_apd_k3" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" rows="2">{{ old('syarat_apd_k3') }}</textarea>
                    </div>
                    <div>
                        <x-input-label for="standar_material" value="Standar Material" />
                        <textarea id="standar_material" name="standar_material" class="block mt-1 w-full border-gray-300 rounded-md shadow-sm" rows="2">{{ old('standar_material') }}</textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-4">
                        <a href="{{ route('kr.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md text-sm">Batal</a>
                        <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm hover:bg-indigo-700">Simpan KR</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>