<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahapPenagihan extends Model
{
    use HasFactory;

    protected $table = 'tahap_penagihans';
    protected $fillable = ['kr_id', 'nomor_tahap', 'tanggal_pengajuan', 'status_penagihan', 'is_locked'];

    protected function casts(): array
    {
        return ['is_locked' => 'boolean'];
    }

    public function kr(): BelongsTo
    {
        return $this->belongsTo(Kr::class, 'kr_id');
    }

    public function pks(): HasMany
    {
        return $this->hasMany(Pk::class, 'tahap_id');
    }
}
