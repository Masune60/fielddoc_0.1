<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">KR (Kontrak Rinci)</h2>
            @can('manage kr')
                <a href="{{ route('kr.create') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-md text-sm font-medium hover:bg-indigo-700">+ Tambah KR</a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 p-4 bg-green-100 border border-green-400 text-green-700 rounded">{{ session('success') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg data-table-card">
                <div class="data-table-toolbar">
                    <span class="data-table-caption">Daftar seluruh Kontrak Rinci yang tercatat.</span>
                    <label class="data-table-search">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8" stroke="currentColor" stroke-width="1.7"/><path d="m16 16 4.5 4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        <input type="search" data-table-search="#kr-table" aria-label="Cari pada halaman ini" placeholder="Cari pada halaman ini">
                    </label>
                </div>
                <div class="data-table-scroll">
                    <table id="kr-table" class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nomor KR</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nama / Deskripsi KR</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">KHS Induk</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tahap</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">PK Terkait</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse ($krs as $kr)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-indigo-600">
                                        <a href="{{ route('kr.show', $kr) }}">{{ $kr->nomor_kr }}</a>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ $kr->spesifikasi_teknis ?: '-' }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-700">
                                        {{ $kr->khs?->nomor_khs ?? '-' }}{{ $kr->khs?->judul_kontrak ? ' - '.$kr->khs->judul_kontrak : '' }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ $kr->tahap_penagihans_count }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-700">{{ $kr->tahapPenagihans->sum('pks_count') }}</td>
                                    <td class="px-6 py-4 text-right text-sm font-medium whitespace-nowrap">
                                        <a href="{{ route('kr.show', $kr) }}" class="text-blue-600 hover:text-blue-900 mr-2">Detail</a>
                                        @can('manage kr')
                                            <a href="{{ route('kr.edit', $kr) }}" class="text-indigo-600 hover:text-indigo-900 mr-2">Edit</a>
                                            <form action="{{ route('kr.destroy', $kr) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus KR ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 hover:text-red-900">Hapus</button>
                                            </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr data-empty-state><td colspan="6" class="data-table-empty">Belum ada data KR.</td></tr>
                            @endforelse
                            <tr data-search-empty hidden><td colspan="6" class="data-table-empty">Tidak ada data yang cocok pada halaman ini.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="data-table-pagination">
                    <span>Menampilkan {{ $krs->firstItem() ?? 0 }} sampai {{ $krs->lastItem() ?? 0 }} dari {{ $krs->total() }} hasil</span>
                    {{ $krs->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
