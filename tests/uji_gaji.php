<?php
declare(strict_types=1);

// Jalankan: php tests/uji_gaji.php  (semua perubahan di-rollback)
if (PHP_SAPI !== 'cli') {
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/penggajian.php';

// Tabel 1.1: id_pegawai => [bonus, potongan, gaji bersih]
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
    $g = new LayananGaji($pdo);
    $p = $g->bukaPeriode(1, 2099);
    $data = [];
    foreach ($g->rekap() as $d) {
        [$bonus, $potongan] = $tabel[$d['id_pegawai']];
        $data[$d['id_pegawai']] = ['pokok' => $d['pokok'], 'bonus' => $bonus, 'potongan' => $potongan];
    }
    cek('Buka ulang memakai periode yang sama', $g->bukaPeriode(1, 2099)->id() === $p->id());
    cek('Draf tidak bisa disahkan', ditolak(fn() => $g->sahkan(1, 4, 0)));

    $hasil = array_column($g->hitungSemua(1, $data), 'bersih', 'id_pegawai');
    foreach ($tabel as $id => $baris) {
        cek("Tabel 1.1 pegawai $id", (int) $hasil[$id] === $baris[2]);
    }
    cek('Total Rp8.150.000', array_sum($hasil) == 8150000);
    cek('Klik Hitung kedua ditolak', ditolak(fn() => $g->hitungSemua(1, $data)));

    // Contoh koreksi di laporan: bonus Barista 1 menjadi 150.000
    $data[1]['bonus'] = 150000;
    $g->simpanDraf(2, $data);
    cek('Koreksi kembali ke Draf', $g->muat($p->id())->status() === 'Draf');
    $total = array_sum(array_column($g->hitungSemua(3, $data), 'bersih'));
    cek('Total setelah koreksi Rp8.200.000', $total == 8200000);
    cek('Konfirmasi total lama ditolak', ditolak(fn() => $g->sahkan(4, 4, 8150000)));

    $salah = $data;
    $salah[2]['potongan'] = 9999999;
    cek('Potongan berlebih ditolak', ditolak(fn() => $g->hitungSemua(4, $salah)));

    $g->sahkan(4, 4, 8200000);
    cek('Final tidak bisa diubah', ditolak(fn() => $g->simpanDraf(5, $data)));
} finally {
    $pdo->rollBack();
}
