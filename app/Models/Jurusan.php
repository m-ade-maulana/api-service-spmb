<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jurusan extends Model
{
    protected $table = 'jurusan';

    protected $fillable = [
        'kode',
        'nama_jurusan',
        'deskripsi',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function pilihanJurusan(): HasMany
    {
        return $this->hasMany(PilihanJurusan::class);
    }

    public function kuotaJurusan(): HasMany
    {
        return $this->hasMany(KuotaJurusan::class);
    }

    public function hasilSeleksiDiterima(): HasMany
    {
        return $this->hasMany(HasilSeleksi::class, 'jurusan_diterima_id');
    }

    public function hasilSeleksiDetail(): HasMany
    {
        return $this->hasMany(HasilSeleksiDetail::class);
    }
}
