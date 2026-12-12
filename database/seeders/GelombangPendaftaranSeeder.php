<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TahunAjaran;
use App\Models\GelombangPendaftaran;

class GelombangPendaftaranSeeder extends Seeder
{
    public function run(): void
    {
        $tahunAjaran = TahunAjaran::where(
            'nama_tahun_ajaran',
            '2027/2028'
        )->firstOrFail();

        $gelombang = [
            [
                'nama_gelombang' => 'Gelombang 1',
                'tanggal_mulai' => '2026-12-15',
                'tanggal_selesai' => '2027-03-31',
                'is_active' => true,
            ],
            [
                'nama_gelombang' => 'Gelombang 2',
                'tanggal_mulai' => '2027-04-01',
                'tanggal_selesai' => '2027-05-27',
                'is_active' => false,
            ],
            [
                'nama_gelombang' => 'Gelombang 3',
                'tanggal_mulai' => '2027-05-28',
                'tanggal_selesai' => '2027-06-10',
                'is_active' => false,
            ],

        ];

        foreach ($gelombang as $item) {
            GelombangPendaftaran::updateOrCreate(
                [
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'nama_gelombang' => $item['nama_gelombang'],
                ],
                $item
            );
        }
    }
}
