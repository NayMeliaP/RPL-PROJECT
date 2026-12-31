<?php
declare(strict_types=1);

const BATAS_NOMINAL = 1000000000;

function jalankanQuery(PDO $pdo, string $sql, array $param = [])
{
    $stmt = $pdo->prepare($sql);
    $stmt->execute($param);
    return $stmt;
}

function dalamTransaksi(PDO $pdo, callable $aksi)
{
    if ($pdo->inTransaction()) {
        return $aksi();
    }
    $pdo->beginTransaction();
    try {
        $hasil = $aksi();
        $pdo->commit();
        return $hasil;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

function periksaBaris(string $nama, array $input): array
{
    $nilai = $salah = [];
    foreach (['pokok' => 1, 'bonus' => 0, 'potongan' => 0] as $kolom => $min) {
        $teks = trim((string) ($input[$kolom] ?? ''));
        if (!ctype_digit($teks) || (int) $teks < $min || (int) $teks > BATAS_NOMINAL) {
            $salah[$kolom] = "$kolom $nama harus rupiah bulat minimal $min.";
        } else {
            $nilai[$kolom] = (int) $teks;
        }
    }
    if (!$salah && $nilai['potongan'] > $nilai['pokok'] + $nilai['bonus']) {
        $salah['potongan'] = "Potongan $nama melebihi gaji pokok + bonus.";
    }
    return [$nilai, $salah];
}

function hitungBersih(int $pokok, int $bonus, int $potongan): int
{
    return $pokok + $bonus - $potongan;
}

function muatPeriode(PDO $pdo, int $id, bool $kunci = false): ?array
{
    $sql = 'SELECT * FROM periode_gaji WHERE id_periode = ?' . ($kunci ? ' FOR UPDATE' : '');
    return jalankanQuery($pdo, $sql, [$id])->fetch() ?: null;
}

function kunciPeriode(PDO $pdo, int $id, int $versi): array
{
    $periode = muatPeriode($pdo, $id, true);
    if (!$periode) {
        throw new RuntimeException('Periode tidak ditemukan.');
    }
    if ($periode['status'] === 'Final') {
        throw new RuntimeException('Periode sudah Final dan tidak bisa diubah.');
    }
    if ((int) $periode['versi'] !== $versi) {
        throw new RuntimeException('Data sudah berubah. Periksa rekap terbaru.');
    }
    return $periode;
}

function ubahStatus(PDO $pdo, int $id, string $status): void
{
    jalankanQuery($pdo, 'UPDATE periode_gaji SET status = ?, versi = versi + 1 WHERE id_periode = ?', [$status, $id]);
}

function rekapGaji(PDO $pdo, int $id): array
{
    return jalankanQuery($pdo, 'SELECT * FROM detail_gaji WHERE id_periode = ? ORDER BY id_pegawai', [$id])->fetchAll();
}

function bukaPeriode(PDO $pdo, int $bulan, int $tahun): int
{
    if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
        throw new InvalidArgumentException('Bulan atau tahun tidak valid.');
    }

    return dalamTransaksi($pdo, function () use ($pdo, $bulan, $tahun) {
        $id = jalankanQuery($pdo, 'SELECT id_periode FROM periode_gaji WHERE bulan = ? AND tahun = ?', [$bulan, $tahun])->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        if (!jalankanQuery($pdo, 'SELECT COUNT(*) FROM pegawai WHERE aktif = 1')->fetchColumn()) {
            throw new RuntimeException('Tidak ada pegawai aktif.');
        }
        jalankanQuery($pdo, 'INSERT INTO periode_gaji (bulan, tahun) VALUES (?, ?)', [$bulan, $tahun]);
        $id = (int) $pdo->lastInsertId();
        jalankanQuery($pdo,
            'INSERT INTO detail_gaji (id_periode, id_pegawai, nama_saat_itu, jabatan_saat_itu, pokok)
             SELECT ?, id_pegawai, nama, jabatan, gaji_pokok FROM pegawai WHERE aktif = 1', [$id]);
        return $id;
    });
}

function prosesGaji(PDO $pdo, int $id, int $versi, array $data, bool $hitung): array
{
    return dalamTransaksi($pdo, function () use ($pdo, $id, $versi, $data, $hitung) {
        kunciPeriode($pdo, $id, $versi);
        $baris = rekapGaji($pdo, $id);
        if (count($data) !== count($baris)) {
            throw new InvalidArgumentException('Daftar pegawai tidak sesuai. Muat ulang halaman.');
        }

        $sah = $salah = [];
        foreach ($baris as $d) {
            $idPegawai = (int) $d['id_pegawai'];
            [$nilai, $pesan] = periksaBaris($d['nama_saat_itu'], (array) ($data[$idPegawai] ?? []));
            if ($pesan) {
                $salah[$idPegawai] = $pesan;
            } else {
                $sah[$idPegawai] = $nilai;
            }
        }
        if ($salah) {
            return $salah;
        }

        foreach ($sah as $idPegawai => $n) {
            $bersih = $hitung ? hitungBersih($n['pokok'], $n['bonus'], $n['potongan']) : null;
            jalankanQuery($pdo,
                'UPDATE detail_gaji SET pokok = ?, bonus = ?, potongan = ?, bersih = ?
                 WHERE id_periode = ? AND id_pegawai = ?',
                [$n['pokok'], $n['bonus'], $n['potongan'], $bersih, $id, $idPegawai]);
        }
        ubahStatus($pdo, $id, $hitung ? 'Terhitung' : 'Draf');
        return [];
    });
}

function sahkanGaji(PDO $pdo, int $id, int $versi, int $jumlah, int $total): void
{
    dalamTransaksi($pdo, function () use ($pdo, $id, $versi, $jumlah, $total) {
        $periode = kunciPeriode($pdo, $id, $versi);
        if ($periode['status'] !== 'Terhitung') {
            throw new RuntimeException('Hitung gaji dulu sebelum disahkan.');
        }
        $rekap = rekapGaji($pdo, $id);
        if (count($rekap) !== $jumlah || array_sum(array_column($rekap, 'bersih')) != $total) {
            throw new RuntimeException('Rekap tidak sesuai. Periksa rekap terbaru.');
        }
        ubahStatus($pdo, $id, 'Final');
    });
}
