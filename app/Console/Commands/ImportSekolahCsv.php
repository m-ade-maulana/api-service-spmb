<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('sekolah:import {file=datasets/data-smp-clean.csv}')]
#[Description('Import master sekolah SMP dan MTs dari CSV')]
class ImportSekolahCsv extends Command
{
    public function handle(): int
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Persiapan File
        |--------------------------------------------------------------------------
        */

        // $path = base_path($this->argument('file'));
        $path = storage_path('app/' . $this->argument('file'));

        if (!is_file($path) || !is_readable($path)) {
            $this->error("File tidak ditemukan atau tidak dapat dibaca: {$path}");
            return self::FAILURE;
        }

        $directory = dirname($path);

        if (!is_dir($directory)) {
            $this->error("Folder tidak ditemukan: {$directory}");
            return self::FAILURE;
        }

        $handle = fopen($path, 'r');

        if ($handle === false) {
            $this->error('Gagal membuka file CSV.');
            return self::FAILURE;
        }

        /*
        |--------------------------------------------------------------------------
        | 2. Mencari Header CSV
        |--------------------------------------------------------------------------
        */

        $headers = [];
        $delimiter = ',';
        $headerLine = 0;

        while (($rawLine = fgets($handle)) !== false) {
            $headerLine++;

            $rawLine = preg_replace('/^\xEF\xBB\xBF/', '', $rawLine);

            $firstColumn = trim(
                explode(',', str_replace(';', ',', $rawLine))[0] ?? ''
            );

            if (strtolower($firstColumn) !== 'npsn') {
                continue;
            }

            $delimiter = substr_count($rawLine, ';')
                > substr_count($rawLine, ',') ? ';' : ',';

            $headers = str_getcsv($rawLine, $delimiter);

            break;
        }

        if (empty($headers)) {
            fclose($handle);

            $this->error('Header CSV dengan kolom npsn tidak ditemukan.');

            return self::FAILURE;
        }

        // Bersihkan BOM dan rapikan header.
        $headers = array_map(
            fn ($header) => strtolower(trim($header)),
            $headers
        );

        // Penyesuaian nama kolom.
        $headerMap = [
            'nama' => 'nama_sekolah',
        ];

        $headers = array_map(
            fn ($header) => $headerMap[$header] ?? $header,
            $headers
        );

        /*
        |--------------------------------------------------------------------------
        | 3. Validasi Header
        |--------------------------------------------------------------------------
        */

        $required = [
            'npsn',
            'nama_sekolah',
            'bentuk',
            'jenjang',
            'kabupaten',
        ];

        foreach ($required as $column) {
            if (!in_array($column, $headers, true)) {
                fclose($handle);

                $this->error("Kolom wajib '{$column}' tidak ditemukan.");

                $this->line(
                    'Kolom CSV: ' . implode(', ', $headers)
                );

                return self::FAILURE;
            }
        }

        $index = array_flip($headers);

        /*
        |--------------------------------------------------------------------------
        | 4. Membuat File Laporan Data Tidak Valid
        |--------------------------------------------------------------------------
        */

        $invalidFile = $directory . DIRECTORY_SEPARATOR . 'data-smp-invalid.csv';

        $invalidHandle = fopen($invalidFile, 'w');

        if ($invalidHandle === false) {
            fclose($handle);

            $this->error('Gagal membuat file laporan data tidak valid.');

            return self::FAILURE;
        }

        fputcsv($invalidHandle, [
            'nomor_baris',
            'npsn',
            'nama_sekolah',
            'kabupaten',
            'alasan',
        ], $delimiter);

        /*
        |--------------------------------------------------------------------------
        | 5. Inisialisasi Variabel
        |--------------------------------------------------------------------------
        */

        $batch = [];
        $batchSize = 500;

        $processed = 0;
        $skipped = 0;
        $invalid = 0;

        $line = $headerLine;

        $allowedBentuk = ['SMP', 'MTS'];

        /*
        |--------------------------------------------------------------------------
        | 6. Fungsi Batch Insert / Update
        |--------------------------------------------------------------------------
        */

        $flush = function () use (&$batch): void {
            if (empty($batch)) {
                return;
            }

            DB::table('sekolah')->upsert(
                $batch,
                ['npsn'],
                [
                    'nama_sekolah',
                    'bentuk',
                    'jenis',
                    'status',
                    'jenjang',
                    'kabupaten',
                    'kecamatan',
                    'kelurahan',
                    'alamat',
                    'jalur',
                    'pembina',
                    'updated_at',
                ]
            );

            $batch = [];
        };

        /*
        |--------------------------------------------------------------------------
        | 7. Proses Import CSV
        |--------------------------------------------------------------------------
        */

        try {
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                $line++;

                if ($row === [null] || $row === []) {
                    continue;
                }

                /*
                | Validasi jumlah kolom.
                */

                if (count($row) !== count($headers)) {
                    $invalid++;

                    fputcsv($invalidHandle, [
                        $line,
                        $row[$index['npsn']] ?? '',
                        $row[$index['nama_sekolah']] ?? '',
                        $row[$index['kabupaten']] ?? '',
                        'Jumlah kolom tidak sesuai. Ditemukan '
                            . count($row)
                            . ', seharusnya '
                            . count($headers),
                    ], $delimiter);

                    continue;
                }

                /*
                | Mapping data CSV.
                */

                $record = [];

                foreach ($index as $column => $position) {
                    $record[$column] = trim(
                        (string) ($row[$position] ?? '')
                    );
                }

                $npsn = $record['npsn'] ?? '';
                $nama = $record['nama_sekolah'] ?? '';
                $bentuk = strtoupper($record['bentuk'] ?? '');
                $kabupaten = $record['kabupaten'] ?? '';

                /*
                |--------------------------------------------------------------------------
                | Filter Bentuk Sekolah
                |--------------------------------------------------------------------------
                */

                if (!in_array($bentuk, $allowedBentuk, true)) {
                    $skipped++;
                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | Validasi Data Wajib
                |--------------------------------------------------------------------------
                */

                $reasons = [];

                if ($npsn === '') {
                    $reasons[] = 'NPSN kosong';
                }

                if ($nama === '') {
                    $reasons[] = 'Nama sekolah kosong';
                }

                if ($kabupaten === '') {
                    $reasons[] = 'Kabupaten kosong';
                }

                if (!empty($reasons)) {
                    $invalid++;

                    fputcsv($invalidHandle, [
                        $line,
                        $npsn,
                        $nama,
                        $kabupaten,
                        implode('; ', $reasons),
                    ], $delimiter);

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | Siapkan Data Sekolah
                |--------------------------------------------------------------------------
                */

                $now = now();

                $batch[] = [
                    'npsn' => $npsn,
                    'nama_sekolah' => $nama,
                    'bentuk' => $bentuk,
                    'jenis' => $record['jenis'] ?? null,
                    'status' => $record['status'] ?? null,
                    'jenjang' => $record['jenjang'] ?? null,
                    'kabupaten' => $kabupaten,
                    'kecamatan' => $record['kecamatan'] ?? null,
                    'kelurahan' => $record['kelurahan'] ?? null,
                    'alamat' => $record['alamat'] ?? null,
                    'jalur' => $record['jalur'] ?? null,
                    'pembina' => $record['pembina'] ?? null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                $processed++;

                /*
                | Simpan setiap 500 data.
                */

                if (count($batch) >= $batchSize) {
                    $flush();

                    $this->line(
                        "Memproses baris CSV: {$line}"
                    );
                }
            }

            /*
            | Simpan sisa batch.
            */

            $flush();

        } catch (\Throwable $e) {
            report($e);

            $this->error(
                'Import gagal. Periksa log Laravel untuk detailnya.'
            );

            if (is_resource($handle)) {
                fclose($handle);
            }

            if (is_resource($invalidHandle)) {
                fclose($invalidHandle);
            }

            return self::FAILURE;
        }

        /*
        |--------------------------------------------------------------------------
        | 8. Tutup File
        |--------------------------------------------------------------------------
        */

        fclose($handle);
        fclose($invalidHandle);

        /*
        |--------------------------------------------------------------------------
        | 9. Tampilkan Hasil Import
        |--------------------------------------------------------------------------
        */

        $this->newLine();

        $this->info('Import selesai.');

        $this->table(
            ['Keterangan', 'Jumlah'],
            [
                ['Data valid diproses', $processed],
                ['Baris dilewati karena bentuk', $skipped],
                ['Baris tidak valid', $invalid],
            ]
        );

        $this->newLine();

        $this->info(
            "File laporan data tidak valid: {$invalidFile}"
        );

        return self::SUCCESS;
    }
}
