<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AturanSeleksi extends Model
{
    protected $table = 'aturan_seleksi';

    protected $fillable = [
        'tahun_ajaran_id',
        'nama_aturan',
        'metode_perhitungan',
        'konfigurasi_bobot',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'konfigurasi_bobot' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function tahunAjaran(): BelongsTo
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function hasilSeleksi(): HasMany
    {
        return $this->hasMany(HasilSeleksi::class, 'aturan_seleksi_id');
    }
}
