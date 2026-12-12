<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Jurusan;

class JurusanSeeder extends Seeder
{
    public function run(): void
    {
        $jurusan = [
            [
                'kode' => 'PPLG',
                'nama_jurusan' => 'Pengembangan Perangkat Lunak dan Gim',
                'is_active' => true,
            ],
            [
                'kode' => 'TJKT',
                'nama_jurusan' => 'Teknik Jaringan Komputer dan Telekomunikasi',
                'is_active' => true,
            ],
            [
                'kode' => 'AKL',
                'nama_jurusan' => 'Akuntansi dan Keuangan Lembaga',
                'is_active' => true,
            ],
            [
                'kode' => 'MP',
                'nama_jurusan' => 'Manajemen Perkantoran',
                'is_active' => true,
            ],
            [
                'kode' => 'DKV',
                'nama_jurusan' => 'Desain Komunikasi Visual',
                'is_active' => true,
            ],
            [
                'kode' => 'BP',
                'nama_jurusan' => 'Broadcasting dan Perfilman',
                'is_active' => true,
            ],
            [
                'kode' => 'AN',
                'nama_jurusan' => 'Animasi',
                'is_active' => true,
            ],
        ];

        foreach ($jurusan as $item) {
            Jurusan::updateOrCreate(
                ['kode' => $item['kode']],
                $item
            );
        }
    }
}
