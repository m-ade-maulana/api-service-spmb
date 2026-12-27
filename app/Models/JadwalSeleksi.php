<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalSeleksi extends Model
{
    protected $table = 'jadwal_seleksi';

    protected $fillable = [
        'pengajuan_id',
        'tanggal_seleksi',
        'jam_test',
        'jam_wawancara',
        'catatan',
        'status',
        'alasan_tidak_hadir',
        'catatan_konfirmasi',
        'created_by',
        'reschedule_approved_by',
        'reschedule_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_seleksi' => 'date',
            'reschedule_approved_at' => 'datetime',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(
            PengajuanPendaftaran::class,
            'pengajuan_id'
        );
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(
            RiwayatJadwalSeleksi::class,
            'jadwal_seleksi_id'
        )->latest();
    }
}
