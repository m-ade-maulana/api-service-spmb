<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;

/**
 * Membaca data Excel secara bertahap.
 */
class SekolahXlsxReadFilter implements IReadFilter
{
    private int $startRow = 1;
    private int $endRow = 1;

    public function setRows(int $startRow, int $endRow): void
    {
        $this->startRow = $startRow;
        $this->endRow = $endRow;
    }

    public function readCell(
        string $columnAddress,
        int $row,
        string $worksheetName = ''
    ): bool {
        return $row >= $this->startRow && $row <= $this->endRow;
    }
}

#[Signature('sekolah:import-xlsx {file=datasets/data-smp-clean.xlsx}')]
#[Description('Import master sekolah SMP dan MTs dari XLSX')]
class ImportSekolahXlsx extends Command
{
    public function handle(): int
    {
        /*
        |--------------------------------------------------------------------------
        | 1. Persiapan File
        |--------------------------------------------------------------------------
        */

        $path = storage_path('app/' . $this->argument('file'));

        if (!is_file($path) || !is_readable($path)) {
            $this->error("File tidak ditemukan: {$path}");
            return self::FAILURE;
        }

        $directory = dirname($path);

        $invalidFile = $directory . DIRECTORY_SEPARATOR
            . 'data-smp-invalid.csv';

        $invalidHandle = fopen($invalidFile, 'w');

        if ($invalidHandle === false) {
            $this->error('Gagal membuat laporan data tidak valid.');
            return self::FAILURE;
        }

        fputcsv($invalidHandle, [
            'nomor_baris',
            'npsn',
            'nama_sekolah',
            'kabupaten',
            'alasan',
        ]);

        /*
        |--------------------------------------------------------------------------
        | 2. Inisialisasi Reader
        |--------------------------------------------------------------------------
        */

        try {
            $reader = IOFactory::createReader('Xlsx');
            $reader->setReadDataOnly(true);

            // Informasi sheet tanpa membaca seluruh isi workbook.
            $sheets = $reader->listWorksheetInfo($path);

            if (empty($sheets)) {
                throw new \RuntimeException('Sheet Excel tidak ditemukan.');
            }

            // Untuk tahap ini kita gunakan sheet pertama.
            $sheetInfo = $sheets[0];

            $sheetName = $sheetInfo['worksheetName'];
            $totalRows = $sheetInfo['totalRows'];
            $totalColumns = $sheetInfo['totalColumns'];

            $lastColumn = Coordinate::stringFromColumnIndex(
                $totalColumns
            );

            $reader->setLoadSheetsOnly($sheetName);

            $filter = new SekolahXlsxReadFilter();

            $reader->setReadFilter($filter);

            /*
            |--------------------------------------------------------------------------
            | 3. Mencari Header
            |--------------------------------------------------------------------------
            */

            $filter->setRows(1, min(30, $totalRows));

            $spreadsheet = $reader->load($path);
            $sheet = $spreadsheet->getSheet(0);

            $headerRow = null;
            $headers = [];

            for ($row = 1; $row <= min(30, $totalRows); $row++) {
                $values = $sheet->rangeToArray(
                    "A{$row}:{$lastColumn}{$row}",
                    null,
                    true,
                    false
                )[0];

                $normalized = array_map(
                    fn ($value) => strtolower(trim(
                        preg_replace('/^\xEF\xBB\xBF/', '', (string) $value)
                    )),
                    $values
                );

                if (in_array('npsn', $normalized, true)) {
                    $headerRow = $row;
                    $headers = $normalized;
                    break;
                }
            }

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet, $sheet);

            if ($headerRow === null) {
                throw new \RuntimeException(
                    'Header Excel dengan kolom npsn tidak ditemukan.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 4. Mapping dan Validasi Header
            |--------------------------------------------------------------------------
            */

            $headerMap = [
                'nama' => 'nama_sekolah',
            ];

            $headers = array_map(
                fn ($header) => $headerMap[$header] ?? $header,
                $headers
            );

            $required = [
                'npsn',
                'nama_sekolah',
                'bentuk',
                'jenjang',
                'kabupaten',
            ];

            foreach ($required as $column) {
                if (!in_array($column, $headers, true)) {
                    throw new \RuntimeException(
                        "Kolom wajib '{$column}' tidak ditemukan."
                    );
                }
            }

            $index = array_flip($headers);

            /*
            |--------------------------------------------------------------------------
            | 5. Inisialisasi Batch
            |--------------------------------------------------------------------------
            */

            $batch = [];
            $batchSize = 500;

            $processed = 0;
            $skipped = 0;
            $invalid = 0;

            $allowedBentuk = ['SMP', 'MTS'];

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
            | 6. Proses XLSX Secara Bertahap
            |--------------------------------------------------------------------------
            */

            $chunkSize = 2000;

            for (
                $startRow = $headerRow + 1;
                $startRow <= $totalRows;
                $startRow += $chunkSize
            ) {
                $endRow = min(
                    $startRow + $chunkSize - 1,
                    $totalRows
                );

                $filter->setRows($startRow, $endRow);

                $spreadsheet = $reader->load($path);
                $sheet = $spreadsheet->getSheet(0);

                for ($row = $startRow; $row <= $endRow; $row++) {
                    $values = $sheet->rangeToArray(
                        "A{$row}:{$lastColumn}{$row}",
                        null,
                        true,
                        false
                    )[0];

                    $record = [];

                    foreach ($index as $column => $position) {
                        $record[$column] = trim(
                            (string) ($values[$position] ?? '')
                        );
                    }

                    // Lewati baris kosong.
                    if (empty(array_filter($record, fn ($value) => $value !== ''))) {
                        continue;
                    }

                    $npsn = $record['npsn'] ?? '';
                    $nama = $record['nama_sekolah'] ?? '';
                    $bentuk = strtoupper($record['bentuk'] ?? '');
                    $kabupaten = $record['kabupaten'] ?? '';

                    /*
                    | Filter Bentuk Sekolah
                    */

                    if (!in_array($bentuk, $allowedBentuk, true)) {
                        $skipped++;
                        continue;
                    }

                    /*
                    | Validasi Data Wajib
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
                            $row,
                            $npsn,
                            $nama,
                            $kabupaten,
                            implode('; ', $reasons),
                        ]);

                        continue;
                    }

                    /*
                    | Siapkan Data Sekolah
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

                    if (count($batch) >= $batchSize) {
                        $flush();
                    }
                }

                $spreadsheet->disconnectWorksheets();
                unset($spreadsheet, $sheet);

                $this->line(
                    "Memproses baris Excel: {$endRow}/{$totalRows}, Data gagal : {$invalid}"
                );
            }

            /*
            |--------------------------------------------------------------------------
            | 7. Simpan Sisa Batch
            |--------------------------------------------------------------------------
            */

            $flush();

            /*
            |--------------------------------------------------------------------------
            | 8. Tampilkan Hasil
            |--------------------------------------------------------------------------
            */

            $this->newLine();

            $this->info('Import XLSX selesai.');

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

        } catch (\Throwable $e) {
            report($e);

            $this->error('Import gagal: ' . $e->getMessage());

            return self::FAILURE;

        } finally {
            if (is_resource($invalidHandle)) {
                fclose($invalidHandle);
            }
        }
    }
}
