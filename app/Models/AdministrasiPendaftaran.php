<?php

namespace App\Models;

use App\Models\PengajuanPendaftaran;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdministrasiPendaftaran extends Model
{
    protected $table = 'administrasi_pendaftaran';

    protected $fillable = [
        'pengajuan_id',
        'status_administrasi',
        'batas_waktu',
        'tanggal_buka_tabungan',
        'verified_by',
        'verified_at',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'batas_waktu' => 'datetime',
            'tanggal_buka_tabungan' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(
            PengajuanPendaftaran::class,
            'pengajuan_id'
        );
    }

    public function adminVerifikator(): BelongsTo
    {
        return $this->belongsTo(
            Admin::class,
            'verified_by'
        );
    }

    // Relasi ke pengajuan pendaftaran
    public function pengajuanPendaftaran()
    {
        return $this->belongsTo(
            PengajuanPendaftaran::class,
            'pengajuan_id'
        );
    }
}
