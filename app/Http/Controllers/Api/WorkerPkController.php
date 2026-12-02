<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkerPkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $pks = Pk::query()
            ->where('worker_id', $request->user()->id)
            ->whereIn('status_konstruksi', ['PROSES', 'DALAM PROSES'])
            ->with('tahapPenagihan')
            ->withCount('fotoDokumentasis')
            ->get()
            ->map(fn (Pk $pk) => [
                'id' => $pk->id,
                'nomor_pk' => $pk->nomor_pk,
                'nama_pekerjaan' => $pk->nama_pekerjaan,
                'status_konstruksi' => $this->apiStatus($pk),
                'fotos_count' => $pk->foto_dokumentasis_count,
                'is_locked' => (bool) ($pk->tahapPenagihan?->is_locked ?? false),
            ]);

        return response()->json(['data' => $pks]);
    }

    public function show(Request $request, Pk $pk): JsonResponse
    {
        if ((int) $pk->worker_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Akses ditolak.'], 403);
        }

        $pk->load([
            'tahapPenagihan',
            'fotoDokumentasis' => fn (HasMany $query) => $query
                ->orderBy('created_at')
                ->orderBy('id'),
        ]);

        return response()->json([
            'id' => $pk->id,
            'nomor_pk' => $pk->nomor_pk,
            'nama_pekerjaan' => $pk->nama_pekerjaan,
            'status_konstruksi' => $this->apiStatus($pk),
            'is_locked' => (bool) ($pk->tahapPenagihan?->is_locked ?? false),
            'fotos' => $pk->fotoDokumentasis
                ->values()
                ->map(fn ($foto, int $index) => [
                    'urutan' => $index + 1,
                    'id' => $foto->id,
                    'file_url' => asset('storage/'.$foto->file_path_url),
                    'latitude' => $foto->latitude,
                    'longitude' => $foto->longitude,
                    'timestamp_exif' => $foto->timestamp_exif,
                    'uploaded_at' => $foto->created_at,
                ]),
        ]);
    }

    private function apiStatus(Pk $pk): string
    {
        return $pk->status_konstruksi === 'PROSES'
            ? 'DALAM PROSES'
            : $pk->status_konstruksi;
    }
}
