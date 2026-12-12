<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\TahunAjaran;
use App\Models\AturanSeleksi;

class AturanSeleksiSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tahunAjaran = TahunAjaran::where(
            'nama_tahun_ajaran',
            '2027/2028'
        )->firstOrFail(); // Ambil tahun ajaran pertama dari database

        AturanSeleksi::updateOrCreate(
            [
                'tahun_ajaran_id' => $tahunAjaran->id,
                'nama_aturan' => 'Aturan Seleksi 2027/2028'
            ],
            [
                'metode_perhitungan' => 'RATA_RATA',
                'konfigurasi_bobot' => [
                    'bahasa_inggris' => 33.33,
                    'matematika' => 33.33,
                    'bahasa_indonesia' => 33.34
                ],
                'is_active' => true
            ]
        );
    }
}
