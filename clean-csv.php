
<?php

$inputFile   = __DIR__ . '/storage/app/datasets/data-smp.csv';
$outputFile  = __DIR__ . '/storage/app/datasets/data-smp-clean.csv';
$invalidFile = __DIR__ . '/storage/app/datasets/data-smp-unfixed.csv';

if (!file_exists($inputFile)) {
    exit("File sumber tidak ditemukan.\n");
}

$input   = fopen($inputFile, 'r');
$output  = fopen($outputFile, 'w');
$invalid = fopen($invalidFile, 'w');

if (!$input || !$output || !$invalid) {
    exit("Gagal membuka file.\n");
}

$total = 0;
$fixed = 0;
$unchanged = 0;
$failed = 0;

while (($line = fgets($input)) !== false) {

    $total++;

    // 1. Hilangkan baris kosong sepenuhnya.
    $line = trim($line);

    if ($line === '') {
        continue;
    }

    // 2. Pisahkan penanda akhir record.
    $suffix = '';

    if (preg_match('/(;{3,})$/', $line, $matches)) {
        $suffix = $matches[1];
        $line = substr($line, 0, -strlen($suffix));
    }

    $line = trim($line);

    // 3. Hilangkan kutip pembungkus seluruh baris.
    if (
        str_starts_with($line, '"') &&
        str_ends_with($line, '"')
    ) {
        $line = substr($line, 1, -1);
    }

    // 4. Pecah berdasarkan koma.
    $columns = explode(',', $line);

    // 5. Jika tepat 12 kolom, pertahankan.
    if (count($columns) === 12) {
        $result = $columns;
        $unchanged++;
    } else {

        // Kurang dari 12 kolom tidak bisa diperbaiki
        // menggunakan asumsi penggabungan alamat.
        if (count($columns) < 12) {
            fwrite($invalid, $line . $suffix . "\n");
            $failed++;
            continue;
        }

        // 6. Sembilan kolom pertama.
        $firstNine = array_slice($columns, 0, 9);

        // 7. Dua kolom terakhir.
        $lastTwo = array_slice($columns, -2);

        // 8. Sisanya merupakan bagian alamat.
        $alamatParts = array_slice($columns, 9, -2);

        $alamat = implode(' ', $alamatParts);

        // 9. Bersihkan alamat.
        $alamat = str_replace('"', '', $alamat);
        $alamat = preg_replace('/\s+/', ' ', trim($alamat));

        $result = array_merge(
            $firstNine,
            [$alamat],
            $lastTwo
        );

        if (count($result) !== 12) {
            fwrite($invalid, $line . $suffix . "\n");
            $failed++;
            continue;
        }

        $fixed++;
    }

    // 10. Tulis satu record dalam satu baris.
    fwrite(
        $output,
        implode(',', $result) . $suffix . "\n"
    );
}

fclose($input);
fclose($output);
fclose($invalid);

echo "\n===== HASIL PEMBERSIHAN CSV =====\n";
echo "Total baris        : {$total}\n";
echo "Berhasil diperbaiki: {$fixed}\n";
echo "Tidak perlu diubah : {$unchanged}\n";
echo "Gagal diperbaiki   : {$failed}\n";

echo "\nFile hasil:\n{$outputFile}\n";
echo "\nFile data bermasalah:\n{$invalidFile}\n";
