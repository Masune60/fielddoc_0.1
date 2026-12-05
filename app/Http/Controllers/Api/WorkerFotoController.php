<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FotoDokumentasi;
use App\Models\Pk;
use App\Services\FotoExifReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WorkerFotoController extends Controller
{
    public function __construct(private FotoExifReader $exifReader)
    {
    }

    public function store(Request $request, Pk $pk): JsonResponse
    {
        $pk->loadMissing('tahapPenagihan');
        if ($this->photoChangesBlocked($pk)) {
            return $this->lockedResponse();
        }

        $data = $request->validate([
            'foto' => ['required', 'image', 'mimes:jpeg,jpg,png', 'max:10240'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'timestamp_exif' => ['nullable', 'string'],
        ]);

        $path = $request->file('foto')->store('foto_dokumentasi', 'public');
        if ($path === false) {
            return response()->json(['message' => 'Foto gagal disimpan.'], 500);
        }

        $exif = $this->exifReader->read(Storage::disk('public')->path($path));
        $foto = FotoDokumentasi::create([
            'pk_id' => $pk->id,
            'uploader_id' => $request->user()->id,
            'file_path_url' => $path,
            'latitude' => $data['latitude'] ?? $exif['latitude'],
            'longitude' => $data['longitude'] ?? $exif['longitude'],
            'timestamp_exif' => $data['timestamp_exif'] ?? $exif['timestamp_exif'],
            'status_verifikasi' => 'PENDING',
        ]);

        return response()->json([
            'message' => 'Foto berhasil diunggah.',
            'data' => [
                'id' => $foto->id,
                'file_url' => asset('storage/'.$foto->file_path_url),
                'latitude' => $foto->latitude,
                'longitude' => $foto->longitude,
                'timestamp_exif' => $foto->timestamp_exif,
                'uploaded_at' => $foto->created_at,
            ],
        ], 201);
    }

    public function destroy(Request $request, FotoDokumentasi $foto): JsonResponse
    {
        $pk = $foto->pk;
        $pk->loadMissing('tahapPenagihan');
        if ($this->photoChangesBlocked($pk)) {
            return $this->lockedResponse();
        }

        $disk = Storage::disk('public');
        if ($disk->exists($foto->file_path_url) && ! $disk->delete($foto->file_path_url)) {
            return response()->json(['message' => 'File foto gagal dihapus.'], 500);
        }

        $foto->delete();

        return response()->json(['message' => 'Foto berhasil dihapus.']);
    }

    private function lockedResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'Foto tidak dapat diubah karena PK selesai atau tahap penagihan dikunci.',
        ], 403);
    }

    private function photoChangesBlocked(Pk $pk): bool
    {
        return $pk->status_konstruksi === 'SELESAI_100'
            || (bool) ($pk->tahapPenagihan?->is_locked ?? false);
    }
}
