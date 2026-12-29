<?php
declare(strict_types=1);

// Jalankan: php tests/uji_gaji.php  (semua perubahan di-rollback)
if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/penggajian.php';

// CONTOH SAJA: ganti dengan angka Tabel 1.1. [id_pegawai => [bonus, potongan]]
$contoh = [1 => [100000, 0], 2 => [100000, 50000], 3 => [50000, 0], 4 => [0, 50000]];

function cek(string $nama, bool $lulus): void
{
    echo ($lulus ? 'LULUS  ' : 'GAGAL  ') . $nama . PHP_EOL;
}

function ditolak(callable $aksi): bool
{
    try {
        $aksi();
        return false;
    } catch (InvalidArgumentException | RuntimeException $e) {
        return true;
    }
}

$pdo->beginTransaction();
try {
    $id = buatPeriode($pdo, 1, 2099);
    $data = [];
    foreach (ambilDetail($pdo, $id) as $d) {
        [$bonus, $potongan] = $contoh[$d['id_pegawai']] ?? [0, 0];
        $data[$d['id_pegawai']] = ['pokok' => $d['pokok'], 'bonus' => $bonus, 'potongan' => $potongan];
    }
    cek('4 pegawai tersalin', count($data) === 4);
    cek('Draf tidak bisa difinalkan', ditolak(fn() => finalkanPeriode($pdo, $id, 1)));

    simpanKomponen($pdo, $id, 1, $data);
    $total = hitungPeriode($pdo, $id, 2);
    cek("Total Rp8.150.000 (hasil: $total)", $total === 8150000);

    finalkanPeriode($pdo, $id, 3);
    cek('Final tidak bisa diubah', ditolak(fn() => simpanKomponen($pdo, $id, 4, $data)));
    cek('Potongan berlebih ditolak', ditolak(fn() => hitungBersih(100, 0, 101)));
    cek('Angka negatif ditolak', ditolak(fn() => validasiNominal('-5', 'Bonus')));
    cek('Periode ganda ditolak', ditolak(fn() => buatPeriode($pdo, 1, 2099)));
} finally {
    $pdo->rollBack();
}
