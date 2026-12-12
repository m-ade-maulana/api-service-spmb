<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\TahunAjaran;
use App\Models\Jurusan;
use App\Models\KuotaJurusan;

class KuotaJurusanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tahunAjaran = TahunAjaran::where(
            'nama_tahun_ajaran',
            '2026/2027'
        )->firstOrFail();

        $kuota = [
            'PPLG' => 36,
            'TJKT' => 72,
            'MP' => 72,
            'AKL' => 36,
            'BP' => 36,
            'AN' => 36,
            'DKV' => 36
        ];

        foreach ($kuota as $kode => $jumlah) {
            $jurusan = Jurusan::where('kode', $kode)->firstOrFail();

            KuotaJurusan::updateOrCreate(
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'jurusan_id' => $jurusan->id
                ],
                [
                    'jumlah_kuota' => $jumlah
                ]
            );
        }
    }
}
