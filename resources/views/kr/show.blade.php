<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail KR: {{ $kr->nomor_kr }}</h2>
            <div class="flex gap-2">
                @can('manage kr')
                    <a href="{{ route('kr.edit', $kr) }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-medium hover:bg-indigo-700">Edit KR</a>
                @endcan
                <a href="{{ route('kr.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md text-sm font-medium">Kembali ke daftar KR</a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-4 bg-green-100 border border-green-400 text-green-700 rounded">{{ session('success') }}</div>
            @endif

            <section class="bg-white p-6 rounded-lg shadow-sm">
                <h3 class="text-lg font-bold text-gray-900">{{ $kr->nomor_kr }}</h3>
                <p class="mt-2 text-sm text-gray-600">
                    KHS Induk:
                    @if ($kr->khs)
                        <a href="{{ route('khs.show', $kr->khs) }}" class="text-indigo-600 hover:underline">{{ $kr->khs->nomor_khs }} - {{ $kr->khs->judul_kontrak }}</a>
                    @else
                        -
                    @endif
                </p>
                <dl class="mt-5 grid gap-5 md:grid-cols-3">
                    <div><dt class="text-sm font-medium text-gray-500">Spesifikasi teknis</dt><dd class="mt-1 text-sm text-gray-900">{{ $kr->spesifikasi_teknis ?: '-' }}</dd></div>
                    <div><dt class="text-sm font-medium text-gray-500">Syarat APD K3</dt><dd class="mt-1 text-sm text-gray-900">{{ $kr->syarat_apd_k3 ?: '-' }}</dd></div>
                    <div><dt class="text-sm font-medium text-gray-500">Standar material</dt><dd class="mt-1 text-sm text-gray-900">{{ $kr->standar_material ?: '-' }}</dd></div>
                </dl>
            </section>

            <section class="bg-white p-6 rounded-lg shadow-sm">
                <h3 class="font-bold text-gray-800 mb-4">Tahap Penagihan dan PK Terkait</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tahap Penagihan</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Jumlah PK</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($kr->tahapPenagihans as $tahap)
                                <tr>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $tahap->nomor_tahap }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ match ($tahap->status_penagihan) { 'DRAFT' => 'Draft', 'DIAJUKAN' => 'Diajukan', 'DICAIRKAN' => 'Dicairkan', default => $tahap->status_penagihan } }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ $tahap->pks->count() }}</td>
                                    <td class="px-6 py-4 text-right text-sm"><a href="{{ route('tahap.show', $tahap) }}" class="text-indigo-600 hover:underline">Lihat tahap</a></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-6 py-6 text-center text-sm text-gray-500">Belum ada tahap penagihan untuk KR ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
