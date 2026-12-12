<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'nama_tahun_ajaran',
        'tahun_mulai',
        'tahun_selesai',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'tahun_mulai' => 'integer',
            'tahun_selesai' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function gelombangPendaftaran(): HasMany
    {
        return $this->hasMany(GelombangPendaftaran::class);
    }

    public function kuotaJurusan(): HasMany
    {
        return $this->hasMany(KuotaJurusan::class);
    }

    public function aturanSeleksi(): HasMany
    {
        return $this->hasMany(AturanSeleksi::class);
    }
}
