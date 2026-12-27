<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PengajuanPendaftaran extends Model
{
    protected $table = 'pengajuan_pendaftaran';

    protected $fillable = [
        'user_id',
        'gelombang_id',
        'nomor_tracking',
        'nik',
        'status',
        'catatan_penolakan',
        'bagian_perlu_perbaikan',
        'verified_by',
        'verified_at',
        'client_submission_id',
    ];

    protected function casts(): array {
        return [
            'bagian_perlu_perbaikan' => 'array',
            'verified_at' => 'datetime',
            'account_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function gelombangPendaftaran(): BelongsTo
    {
        return $this->belongsTo(
            GelombangPendaftaran::class,
            'gelombang_id'
        );
    }

    public function adminVerifikator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'verified_by');
    }

    public function biodata(): HasOne
    {
        return $this->hasOne(BiodataCalonSiswa::class, 'pengajuan_id');
    }

    public function dataOrangTua(): HasOne
    {
        return $this->hasOne(DataOrangTua::class, 'pengajuan_id');
    }

    public function dataPeriodik(): HasOne
    {
        return $this->hasOne(DataPeriodik::class, 'pengajuan_id');
    }

    public function nilaiRaport(): HasOne
    {
        return $this->hasOne(NilaiRaport::class, 'pengajuan_id');
    }

    public function berkasPendaftaran(): HasMany
    {
        return $this->hasMany(BerkasPendaftaran::class, 'pengajuan_id');
    }

    public function pilihanJurusan(): HasMany
    {
        return $this->hasMany(PilihanJurusan::class, 'pengajuan_id');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatusPendaftaran::class, 'pengajuan_id');
    }

    public function hasilSeleksi(): HasOne
    {
        return $this->hasOne(HasilSeleksi::class, 'pengajuan_id');
    }

    public function administrasi(): HasOne
    {
        return $this->hasOne(AdministrasiPendaftaran::class, 'pengajuan_id');
    }

    public function jadwalSeleksi(): HasOne
    {
        return $this->hasOne(JadwalSeleksi::class, 'pengajuan_id');
    }
}
