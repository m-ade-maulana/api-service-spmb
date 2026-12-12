<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TahunAjaran;

class TahunAjaranSeeder extends Seeder
{
    public function run(): void
    {
        TahunAjaran::updateOrCreate(
            [
                'nama_tahun_ajaran' => '2026/2027',
            ],
            [
                'tahun_mulai' => 2026,
                'tahun_selesai' => 2027,
                'is_active' => true,
            ]
        );
    }
}
