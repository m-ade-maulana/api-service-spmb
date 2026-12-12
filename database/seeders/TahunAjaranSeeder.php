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
                'nama_tahun_ajaran' => '2027/2028',
            ],
            [
                'tahun_mulai' => 2027,
                'tahun_selesai' => 2028,
                'is_active' => true,
            ]
        );
    }
}
