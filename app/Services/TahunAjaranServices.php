<?php

namespace App\Services;

use App\Models\TahunAjaran;
use App\Models\GelombangPendaftaran;
use Illuminate\Support\Carbon;
use Illuminate\Database\Eloquent\Collection;
use LogicException;

class TahunAjaranServices {
    public function getTahunAjaranAktif(): ?TahunAjaran {
        $tahunAjaran = TahunAjaran::where('is_active', true)->limit(2)->get();

        // Memastikan hanya ada satu ajaran baru yang aktif
        if($tahunAjaran->count() > 1) {
            throw new LogicException('Terdapat lebih dari satu tahun ajaran aktif');
        }

        return $tahunAjaran->first();
    }

    // Mengambil seluruh daftar tahun ajaran yang ada
    public function getDaftarTahunAjaran(): Collection {
        return TahunAjaran::orderByDesc('tahun_mulai')->get();
    }

    // Mengambil daftar gelombang berdasarkan tahun ajaran;
    public function getGelombangByTahunAjaran(int $tahunAjaranId) {
        $gelombang_pendaftaran = GelombangPendaftaran::where('tahun_ajaran_id', $tahunAjaranId)
            ->orderBy('tanggal_mulai')
            ->get();

        return $gelombang_pendaftaran;
    }

    // Mengambil gelombang yang aktif dan masih dalam period pendaftaran
    public function getGelombangAktif(): ?GelombangPendaftaran {
        $tanggal_sekarang = Carbon::today();

        $gelombang = GelombangPendaftaran::where('is_active', true)
            ->whereDate('tanggal_mulai', '<=', $tanggal_sekarang)
            ->whereDate('tanggal_selesai', '>=', $tanggal_sekarang)
            ->limit(2)
            ->get();

        if($gelombang->count() > 1) {
            throw new LogicException('Terdapat lebih dari satu gelombang yang aktif.');
        }

        return $gelombang->first();
    }

    /**
     * Memeriksa apakah pendaftaran sedang dibuka.
     */
    public function getStatusPendaftaran(): array
    {
        $tahunAjaran = $this->getTahunAjaranAktif();

        if (!$tahunAjaran) {
            return [
                'is_open' => false,
                'message' => 'Belum ada tahun ajaran aktif.',
                'tahun_ajaran' => null,
                'gelombang' => null,
            ];
        }

        $gelombang = $this->getGelombangAktif();

        if (!$gelombang) {
            return [
                'is_open' => false,
                'message' => 'Pendaftaran sedang tidak dibuka.',
                'tahun_ajaran' => $tahunAjaran,
                'gelombang' => null,
            ];
        }

        // Pastikan gelombang berasal dari tahun ajaran aktif.
        if ($gelombang->tahun_ajaran_id !== $tahunAjaran->id) {
            return [
                'is_open' => false,
                'message' => 'Tidak ada gelombang pendaftaran untuk tahun ajaran aktif.',
                'tahun_ajaran' => $tahunAjaran,
                'gelombang' => null,
            ];
        }

        return [
            'is_open' => true,
            'message' => 'Pendaftaran sedang dibuka.',
            'tahun_ajaran' => $tahunAjaran,
            'gelombang' => $gelombang,
        ];
    }

}
