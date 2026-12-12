<?php

namespace App\Services;

use App\Models\Jurusan;
use Illuminate\Database\Eloquent\Collection;

class JurusanServices
{
    /**
     * Mengambil seluruh jurusan yang aktif.
     */
    public function getJurusanAktif(): Collection
    {
        return Jurusan::where('is_active', true)
            ->orderBy('nama_jurusan')
            ->get();
    }

    /**
     * Mengambil detail jurusan berdasarkan kode.
     */
    public function getJurusanByKode(string $kode): ?Jurusan
    {
        return Jurusan::where('kode', $kode)
            ->where('is_active', true)
            ->first();
    }
}
