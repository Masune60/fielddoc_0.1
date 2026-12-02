<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pk extends Model
{
    use HasFactory;

    protected $table = 'pks';
    protected $fillable = ['tahap_id', 'worker_id', 'nomor_pk', 'nama_pekerjaan', 'nilai_pekerjaan', 'status_konstruksi'];

    public function tahapPenagihan(): BelongsTo
    {
        return $this->belongsTo(TahapPenagihan::class, 'tahap_id');
    }

    public function fotoDokumentasis(): HasMany
    {
        return $this->hasMany(FotoDokumentasi::class, 'pk_id');
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'worker_id');
    }
}
