<?php

namespace App\Http\Controllers;

use App\Models\Khs;
use App\Models\Kr;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KrController extends Controller
{
    public function index(): View
    {
        $krs = Kr::with(['khs', 'tahapPenagihans' => fn ($query) => $query->withCount('pks')])
            ->withCount('tahapPenagihans')
            ->latest()
            ->paginate(10);

        return view('kr.index', compact('krs'));
    }

    public function create(Request $request): View
    {
        $khsList = Khs::orderBy('nomor_khs')->get();
        $selectedKhsId = $request->get('khs_id');

        return view('kr.create', compact('khsList', 'selectedKhsId'));
    }

    public function show(Kr $kr): View
    {
        $kr->load(['khs', 'tahapPenagihans.pks']);

        return view('kr.show', compact('kr'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'khs_id' => 'required|exists:khs,id',
            'nomor_kr' => 'required|string|unique:krs,nomor_kr',
            'spesifikasi_teknis' => 'nullable|string',
            'syarat_apd_k3' => 'nullable|string',
            'standar_material' => 'nullable|string',
        ]);

        $kr = Kr::create($data);

        return redirect()->route('kr.show', $kr)->with('success', 'Kontrak Rinci (KR) berhasil ditambahkan.');
    }

    public function edit(Kr $kr): View
    {
        $khsList = Khs::orderBy('nomor_khs')->get();

        return view('kr.edit', compact('kr', 'khsList'));
    }

    public function update(Request $request, Kr $kr)
    {
        $data = $request->validate([
            'khs_id' => 'required|exists:khs,id',
            'nomor_kr' => 'required|string|unique:krs,nomor_kr,' . $kr->id,
            'spesifikasi_teknis' => 'nullable|string',
            'syarat_apd_k3' => 'nullable|string',
            'standar_material' => 'nullable|string',
        ]);

        $kr->update($data);

        return redirect()->route('kr.show', $kr)->with('success', 'Kontrak Rinci (KR) berhasil diperbarui.');
    }

    public function destroy(Kr $kr)
    {
        $kr->delete();

        return redirect()->route('kr.index')->with('success', 'Kontrak Rinci (KR) berhasil dihapus.');
    }
}