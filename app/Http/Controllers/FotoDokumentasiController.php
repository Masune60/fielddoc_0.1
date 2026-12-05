<?php

namespace App\Http\Controllers;

use App\Models\FotoDokumentasi;
use App\Models\Pk;
use App\Services\FotoExifReader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FotoDokumentasiController extends Controller
{
    public function __construct(private FotoExifReader $exifReader)
    {
    }

    public function show(FotoDokumentasi $foto)
    {
        if (!Storage::disk('public')->exists($foto->file_path_url)) {
            abort(404);
        }

        return Storage::disk('public')->response(
            $foto->file_path_url,
            basename($foto->file_path_url),
            [],
            'inline'
        );
    }

    public function store(Request $request, Pk $pk)
    {
        $user = $request->user();
        $pk->loadMissing('tahapPenagihan');
        if ($this->photoChangesBlocked($pk)) {
            abort(403, 'Foto tidak dapat diubah karena PK selesai atau tahap penagihan dikunci.');
        }

        $request->validate([
            'foto' => 'required|image|mimes:jpeg,jpg,png|max:10240', // Maksimal 10MB
        ]);

        $file = $request->file('foto');
        $path = $file->store('foto_dokumentasi', 'public');
        $metadata = $this->exifReader->read(Storage::disk('public')->path($path));

        FotoDokumentasi::create([
            'pk_id' => $pk->id,
            'uploader_id' => $user->id,
            'file_path_url' => $path,
            'latitude' => $metadata['latitude'],
            'longitude' => $metadata['longitude'],
            'timestamp_exif' => $metadata['timestamp_exif'],
            'status_verifikasi' => 'PENDING',
        ]);

        $msg = ($metadata['latitude'] !== null && $metadata['longitude'] !== null)
            ? 'Foto dengan koordinat GPS berhasil diunggah.'
            : 'Foto berhasil diunggah, tetapi koordinat GPS tidak ditemukan dalam metadata foto.';

        return redirect()->back()->with('success', $msg);
    }

    public function destroy(Request $request, FotoDokumentasi $foto)
    {
        $user = $request->user();
        $pk = $foto->pk()->with('tahapPenagihan')->firstOrFail();

        if (! $user->hasRole('admin') && ! $user->hasRole('worker')) {
            abort(403);
        }

        if ($this->photoChangesBlocked($pk)) {
            abort(403, 'Foto tidak dapat diubah karena PK selesai atau tahap penagihan dikunci.');
        }

        if (Storage::disk('public')->exists($foto->file_path_url)) {
            Storage::disk('public')->delete($foto->file_path_url);
        }
        $foto->delete();

        return redirect()->back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }

    private function photoChangesBlocked(Pk $pk): bool
    {
        return $pk->status_konstruksi === 'SELESAI_100'
            || (bool) ($pk->tahapPenagihan?->is_locked ?? false);
    }

    public function verify(Request $request, FotoDokumentasi $foto)
    {
        $pk = $foto->pk()->with('tahapPenagihan')->firstOrFail();
        if ($this->photoChangesBlocked($pk)) {
            abort(403, 'Foto tidak dapat diubah karena PK selesai atau tahap penagihan dikunci.');
        }

        $data = $request->validate([
            'status_verifikasi' => ['required', 'in:VALID,INVALID'],
        ]);

        $foto->update($data);

        return redirect()->back()->with('success', 'Status berkas berhasil diverifikasi.');
    }

}
