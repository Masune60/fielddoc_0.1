<?php

namespace App\Http\Controllers;

use App\Models\Pk;
use App\Models\TahapPenagihan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PkController extends Controller
{
    public function index(Request $request)
    {
        $query = Pk::with(['tahapPenagihan.kr.khs', 'fotoDokumentasis']);

        if ($request->user()->hasRole('worker')) {
            $query->where('worker_id', $request->user()->id);
        }

        $pks = $query->latest()->paginate(10);

        return view('pk.index', compact('pks'));
    }

    public function create(Request $request)
    {
        $tahaps = TahapPenagihan::with('kr.khs')->get();
        $workers = User::role('worker')->orderBy('nama_lengkap')->get();
        $selectedTahapId = $request->get('tahap_id');

        return view('pk.create', compact('tahaps', 'workers', 'selectedTahapId'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tahap_id' => ['nullable', 'exists:tahap_penagihans,id'],
            'worker_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'WORKER')),
            ],
            'nomor_pk' => ['required', 'string', 'unique:pks,nomor_pk'],
            'nama_pekerjaan' => ['required', 'string', 'max:255'],
            'nilai_pekerjaan' => ['required', 'numeric', 'min:0'],
            'status_konstruksi' => ['required', 'in:PROSES,SELESAI_100'],
        ]);

        if (! $request->user()->can('assign worker')) {
            unset($data['worker_id']);
        }

        Pk::create($data);

        return redirect()->route('pk.index')->with('success', 'Surat Perintah Kerja (PK) berhasil ditambahkan.');
    }

    public function show(Request $request, Pk $pk)
    {
        if ($request->user()->hasRole('worker') && $pk->worker_id !== $request->user()->id) {
            abort(404);
        }

        $pk->load(['tahapPenagihan.kr.khs', 'fotoDokumentasis.uploader']);

        return view('pk.show', compact('pk'));
    }

    public function edit(Pk $pk)
    {
        $tahaps = TahapPenagihan::with('kr.khs')->get();
        $workers = User::role('worker')->orderBy('nama_lengkap')->get();

        return view('pk.edit', compact('pk', 'tahaps', 'workers'));
    }

    public function update(Request $request, Pk $pk)
    {
        $data = $request->validate([
            'tahap_id' => ['nullable', 'exists:tahap_penagihans,id'],
            'worker_id' => [
                'nullable',
                Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'WORKER')),
            ],
            'nomor_pk' => ['required', 'string', Rule::unique('pks', 'nomor_pk')->ignore($pk->id)],
            'nama_pekerjaan' => ['required', 'string', 'max:255'],
            'nilai_pekerjaan' => ['required', 'numeric', 'min:0'],
            'status_konstruksi' => ['required', 'in:PROSES,SELESAI_100'],
        ]);

        if (! $request->user()->can('assign worker')) {
            unset($data['worker_id']);
        }

        $pk->update($data);

        return redirect()->route('pk.index')->with('success', 'PK/SPK berhasil diperbarui.');
    }

    public function destroy(Pk $pk)
    {
        $pk->delete();

        return redirect()->route('pk.index')->with('success', 'PK/SPK berhasil dihapus.');
    }
}
