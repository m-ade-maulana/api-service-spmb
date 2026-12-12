<?php

namespace App\Services;

use App\Models\KuotaJurusan;
use App\Models\AdministrasiPendaftaran;
use Illuminate\Database\Eloquent\Collection;

class KuotaServices
{
    /**
     * Mengambil seluruh kuota jurusan berdasarkan tahun ajaran.
     */
    public function getKuotaByTahunAjaran(int $tahunAjaranId): Collection
    {
        $daftarKuota = KuotaJurusan::with('jurusan')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->get();

        foreach ($daftarKuota as $kuota) {
            $terisi = $this->getJumlahKuotaTerisi(
                $tahunAjaranId,
                $kuota->jurusan_id
            );

            $kuota->setAttribute('jumlah_terisi', $terisi);
            $kuota->setAttribute(
                'sisa_kuota',
                max(0, $kuota->jumlah_kuota - $terisi)
            );
        }

        return $daftarKuota;
    }

    /**
     * Mengambil kuota jurusan tertentu.
     */
    public function getKuotaJurusan(
        int $tahunAjaranId,
        int $jurusanId
    ): ?KuotaJurusan {
        $kuota = KuotaJurusan::with('jurusan')
            ->where('tahun_ajaran_id', $tahunAjaranId)
            ->where('jurusan_id', $jurusanId)
            ->first();

        if (!$kuota) {
            return null;
        }

        $terisi = $this->getJumlahKuotaTerisi(
            $tahunAjaranId,
            $jurusanId
        );

        $kuota->setAttribute('jumlah_terisi', $terisi);
        $kuota->setAttribute(
            'sisa_kuota',
            max(0, $kuota->jumlah_kuota - $terisi)
        );

        return $kuota;
    }

    /**
     * Menghitung kuota yang sudah terisi.
     * Hanya administrasi berstatus SELESAI yang dihitung.
     */
    public function getJumlahKuotaTerisi(
        int $tahunAjaranId,
        int $jurusanId
    ): int {
        return AdministrasiPendaftaran::where(
            'status_administrasi',
            'SELESAI'
        )
            ->whereHas('pengajuanPendaftaran', function ($query) use (
                $tahunAjaranId,
                $jurusanId
            ) {
                $query->whereHas('gelombangPendaftaran', function ($gelombang) use (
                    $tahunAjaranId
                ) {
                    $gelombang->where(
                        'tahun_ajaran_id',
                        $tahunAjaranId
                    );
                });

                $query->whereHas('hasilSeleksi', function ($hasil) use (
                    $jurusanId
                ) {
                    $hasil->where(
                        'jurusan_diterima_id',
                        $jurusanId
                    );
                });
            })
            ->count();
    }

    /**
     * Menghitung total kuota seluruh jurusan.
     */
    public function getTotalKuota(int $tahunAjaranId): int
    {
        return (int) KuotaJurusan::where(
            'tahun_ajaran_id',
            $tahunAjaranId
        )->sum('jumlah_kuota');
    }
}
