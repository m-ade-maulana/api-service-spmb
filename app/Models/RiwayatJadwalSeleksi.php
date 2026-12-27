<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatJadwalSeleksi extends Model
{
    protected $table = 'riwayat_jadwal_seleksi';

    protected $fillable = [
        'jadwal_seleksi_id',
        'jenis_perubahan',
        'tanggal_seleksi_lama',
        'jam_test_lama',
        'jam_wawancara_lama',
        'tanggal_seleksi_baru',
        'jam_test_baru',
        'jam_wawancara_baru',
        'alasan_perubahan',
        'catatan_konfirmasi',
        'disetujui_oleh',
        'disetujui_pada',
        'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_seleksi_lama' => 'date',
            'tanggal_seleksi_baru' => 'date',
            'disetujui_pada' => 'datetime',
        ];
    }

    public function jadwalSeleksi(): BelongsTo
    {
        return $this->belongsTo(
            JadwalSeleksi::class,
            'jadwal_seleksi_id'
        );
    }
}
