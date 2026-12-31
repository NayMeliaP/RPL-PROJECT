<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/penggajian.php';

$tabel = [1 => [100000, 50000, 2050000], 2 => [50000, 0, 2050000],
          3 => [0, 50000, 1850000], 4 => [100000, 0, 2200000]];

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
    $periode = bukaPeriode($pdo, 1, 2099);
    $data = [];
    foreach (rekapGaji($pdo, $periode) as $d) {
        [$bonus, $potongan] = $tabel[$d['id_pegawai']];
        $data[$d['id_pegawai']] = ['pokok' => $d['pokok'], 'bonus' => $bonus, 'potongan' => $potongan];
    }
    cek('Buka ulang memakai periode yang sama', bukaPeriode($pdo, 1, 2099) === $periode);
    cek('Draf tidak bisa disahkan', ditolak(fn() => sahkanGaji($pdo, $periode, 1, 4, 0)));

    prosesGaji($pdo, $periode, 1, $data, true);
    $hasil = array_column(rekapGaji($pdo, $periode), 'bersih', 'id_pegawai');
    foreach ($tabel as $id => $baris) {
        cek("Tabel 1.1 pegawai $id", (int) $hasil[$id] === $baris[2]);
    }
    cek('Total Rp8.150.000', array_sum($hasil) == 8150000);
    cek('Klik Hitung kedua ditolak', ditolak(fn() => prosesGaji($pdo, $periode, 1, $data, true)));

    $data[1]['bonus'] = 150000;
    prosesGaji($pdo, $periode, 2, $data, false);
    cek('Koreksi kembali ke Draf', muatPeriode($pdo, $periode)['status'] === 'Draf');
    prosesGaji($pdo, $periode, 3, $data, true);
    $total = array_sum(array_column(rekapGaji($pdo, $periode), 'bersih'));
    cek('Total setelah koreksi Rp8.200.000', $total == 8200000);
    cek('Konfirmasi total lama ditolak', ditolak(fn() => sahkanGaji($pdo, $periode, 4, 4, 8150000)));

    $salah = $data;
    $salah[2]['potongan'] = 9999999;
    cek('Potongan berlebih ditolak', (prosesGaji($pdo, $periode, 4, $salah, true) !== []));

    sahkanGaji($pdo, $periode, 4, 4, 8200000);
    cek('Final tidak bisa diubah', ditolak(fn() => prosesGaji($pdo, $periode, 5, $data, false)));
} finally {
    $pdo->rollBack();
}
