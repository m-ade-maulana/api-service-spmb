<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatStatusPendaftaran extends Model
{
    protected $table = 'riwayat_status_pendaftaran';

    // Tabel ini hanya memiliki created_at, tanpa updated_at.
    public const UPDATED_AT = null;

    protected $fillable = [
        'pengajuan_id',
        'status_sebelumnya',
        'status_baru',
        'catatan',
        'admin_id',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(
            PengajuanPendaftaran::class,
            'pengajuan_id'
        );
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
