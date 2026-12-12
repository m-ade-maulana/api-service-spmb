<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KuotaJurusan extends Model
{
    protected $table = 'kuota_jurusan';

    protected $fillable = [
        'tahun_ajaran_id',
        'jurusan_id',
        'jumlah_kuota',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_kuota' => 'integer',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }
}
