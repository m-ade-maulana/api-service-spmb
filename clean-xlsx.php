
<?php

require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

// Lokasi file
$inputFile = __DIR__ . '/storage/app/datasets/data-smp.xlsx';
$outputFile = __DIR__ . '/storage/app/datasets/data-smp-clean.xlsx';

if (!file_exists($inputFile)) {
    exit("File Excel tidak ditemukan: {$inputFile}\n");
}

// Baca Excel
$spreadsheet = IOFactory::load($inputFile);

$totalData = 0;
$totalDibersihkan = 0;

foreach ($spreadsheet->getAllSheets() as $sheet) {

    // Cari kolom nama sekolah pada header baris pertama.
    $highestColumn = $sheet->getHighestColumn();
    $headers = $sheet->rangeToArray(
        'A1:' . $highestColumn . '1',
        null,
        true,
        false
    )[0];

    $namaColumn = null;

    foreach ($headers as $index => $header) {
        $header = strtolower(trim((string) $header));

        if (in_array($header, [
            'nama',
            'nama_sekolah',
            'nama sekolah'
        ], true)) {
            $namaColumn = $index + 1;
            break;
        }
    }

    if ($namaColumn === null) {
        echo "Kolom nama sekolah tidak ditemukan pada sheet: "
            . $sheet->getTitle() . "\n";
        continue;
    }

    $highestRow = $sheet->getHighestRow();

    for ($row = 2; $row <= $highestRow; $row++) {

        $columnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($namaColumn);

        $cell = $sheet->getCell($columnLetter . $row);

        $nama = trim((string) $cell->getValue());

        if ($nama === '') {
            continue;
        }

        $totalData++;

        // Cari kata SMP sebagai kata utuh.
        if (preg_match('/\bSMPN?\b/i', $nama, $matches, PREG_OFFSET_CAPTURE)) {

            $posisi = $matches[0][1];

            // Ambil teks mulai dari SMP.
            $namaBaru = trim(substr($nama, $posisi));

            if ($namaBaru !== $nama) {
                $cell->setValue($namaBaru);
                $totalDibersihkan++;
            }
        }
    }
}

// Simpan sebagai file baru.
$writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
$writer->save($outputFile);

echo "\n===== PEMBERSIHAN SELESAI =====\n";
echo "Total data diperiksa : {$totalData}\n";
echo "Nama dibersihkan     : {$totalDibersihkan}\n";
echo "Nama tidak berubah   : "
    . ($totalData - $totalDibersihkan) . "\n";

echo "File hasil: {$outputFile}\n";
