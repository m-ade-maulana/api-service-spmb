<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HasilSeleksi extends Model
{
    protected $table = 'hasil_seleksi';

    protected $fillable = [
        'pengajuan_id',
        'jurusan_diterima_id',
        'aturan_seleksi_id',
        'nilai_akhir',
        'peringkat',
        'status_hasil',
        'diproses_at',
    ];

    protected function casts(): array
    {
        return [
            'nilai_akhir' => 'decimal:2',
            'peringkat' => 'integer',
            'diproses_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(
            PengajuanPendaftaran::class,
            'pengajuan_id'
        );
    }

    public function jurusanDiterima(): BelongsTo
    {
        return $this->belongsTo(
            Jurusan::class,
            'jurusan_diterima_id'
        );
    }

    public function aturanSeleksi(): BelongsTo
    {
        return $this->belongsTo(
            AturanSeleksi::class,
            'aturan_seleksi_id'
        );
    }

    public function hasilSeleksidetail(): HasMany
    {
        return $this->hasMany(
            HasilSeleksiDetail::class,
            'hasil_seleksi_id'
        );
    }

    public function detailNilaiSeleksi(): HasMany
    {
        return $this->hasMany(
            DetailNilaiSeleksi::class,
            'hasil_seleksi_id'
        );
    }
}
