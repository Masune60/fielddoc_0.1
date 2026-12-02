<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FotoDokumentasi extends Model
{
    use HasFactory;

    protected $table = 'foto_dokumentasis';
    protected $fillable = ['pk_id', 'uploader_id', 'file_path_url', 'latitude', 'longitude', 'timestamp_exif', 'status_verifikasi'];

    public function pk(): BelongsTo
    {
        return $this->belongsTo(Pk::class, 'pk_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploader_id');
    }
}
