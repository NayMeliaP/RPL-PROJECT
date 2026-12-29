<?php
declare(strict_types=1);

// Logika penggajian JejakGaji (Backend 2)

const BATAS_NOMINAL = 1000000000;

// Jalankan dalam transaksi (ikut transaksi luar jika sudah ada)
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

function validasiNominal($nilai, string $label, int $minimal = 0): int
{
    $teks = trim((string) $nilai);
    if (!ctype_digit($teks) || (int) $teks < $minimal || (int) $teks > BATAS_NOMINAL) {
        throw new InvalidArgumentException("$label harus angka bulat minimal $minimal, tanpa titik atau koma.");
    }
    return (int) $teks;
}

function hitungBersih(int $pokok, int $bonus, int $potongan): int
{
    if ($pokok <= 0 || $bonus < 0 || $potongan < 0) {
        throw new InvalidArgumentException('Gaji pokok harus lebih dari 0; bonus dan potongan tidak boleh negatif.');
    }
    if ($potongan > $pokok + $bonus) {
        throw new InvalidArgumentException('Potongan tidak boleh melebihi gaji pokok + bonus.');
    }
    return $pokok + $bonus - $potongan;
}

// Kunci baris periode, tolak jika Final atau sudah diubah dari tab lain
function kunciPeriode(PDO $pdo, int $idPeriode, int $versi): array
{
    $stmt = $pdo->prepare('SELECT * FROM periode_gaji WHERE id_periode = ? FOR UPDATE');
    $stmt->execute([$idPeriode]);
    $periode = $stmt->fetch();

    if (!$periode) {
        throw new RuntimeException('Periode tidak ditemukan.');
    }
    if ($periode['status'] === 'Final') {
        throw new RuntimeException('Periode sudah Final dan tidak bisa diubah.');
    }
    if ((int) $periode['versi'] !== $versi) {
        throw new RuntimeException('Data sudah berubah. Muat ulang halaman lalu coba lagi.');
    }
    return $periode;
}

function ubahStatus(PDO $pdo, int $idPeriode, string $status): void
{
    $pdo->prepare('UPDATE periode_gaji SET status = ?, versi = versi + 1 WHERE id_periode = ?')
        ->execute([$status, $idPeriode]);
}

function ambilDetail(PDO $pdo, int $idPeriode): array
{
    $stmt = $pdo->prepare('SELECT * FROM detail_gaji WHERE id_periode = ? ORDER BY id_pegawai');
    $stmt->execute([$idPeriode]);
    return $stmt->fetchAll();
}

// Buat periode berstatus Draf + salin data pegawai aktif
function buatPeriode(PDO $pdo, int $bulan, int $tahun): int
{
    if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
        throw new InvalidArgumentException('Bulan atau tahun tidak valid.');
    }

    return dalamTransaksi($pdo, function () use ($pdo, $bulan, $tahun) {
        $cek = $pdo->prepare('SELECT 1 FROM periode_gaji WHERE bulan = ? AND tahun = ?');
        $cek->execute([$bulan, $tahun]);
        if ($cek->fetch()) {
            throw new RuntimeException('Periode tersebut sudah ada.');
        }

        $pdo->prepare('INSERT INTO periode_gaji (bulan, tahun) VALUES (?, ?)')
            ->execute([$bulan, $tahun]);
        $id = (int) $pdo->lastInsertId();

        $salin = $pdo->prepare(
            'INSERT INTO detail_gaji (id_periode, id_pegawai, nama_saat_itu, jabatan_saat_itu, pokok)
             SELECT ?, id_pegawai, nama, jabatan, gaji_pokok FROM pegawai WHERE aktif = 1'
        );
        $salin->execute([$id]);

        if ($salin->rowCount() === 0) {
            throw new RuntimeException('Tidak ada pegawai aktif.');
        }
        return $id;
    });
}

// Simpan input. $data = [id_pegawai => ['pokok'=>, 'bonus'=>, 'potongan'=>]]
// Setiap perubahan mengembalikan status ke Draf.
function simpanKomponen(PDO $pdo, int $idPeriode, int $versi, array $data): void
{
    dalamTransaksi($pdo, function () use ($pdo, $idPeriode, $versi, $data) {
        kunciPeriode($pdo, $idPeriode, $versi);
        $update = $pdo->prepare(
            'UPDATE detail_gaji SET pokok = ?, bonus = ?, potongan = ?, bersih = NULL
             WHERE id_periode = ? AND id_pegawai = ?'
        );

        foreach (ambilDetail($pdo, $idPeriode) as $d) {
            $input = $data[$d['id_pegawai']] ?? null;
            if (!is_array($input)) {
                throw new InvalidArgumentException("Data {$d['nama_saat_itu']} belum lengkap.");
            }
            $nama = $d['nama_saat_itu'];
            $pokok = validasiNominal($input['pokok'] ?? '', "Gaji pokok $nama", 1);
            $bonus = validasiNominal($input['bonus'] ?? '', "Bonus $nama");
            $potongan = validasiNominal($input['potongan'] ?? '', "Potongan $nama");
            hitungBersih($pokok, $bonus, $potongan); // validasi potongan
            $update->execute([$pokok, $bonus, $potongan, $idPeriode, $d['id_pegawai']]);
        }
        ubahStatus($pdo, $idPeriode, 'Draf');
    });
}

// Draf -> Terhitung
function hitungPeriode(PDO $pdo, int $idPeriode, int $versi): int
{
    return dalamTransaksi($pdo, function () use ($pdo, $idPeriode, $versi) {
        kunciPeriode($pdo, $idPeriode, $versi);
        $update = $pdo->prepare('UPDATE detail_gaji SET bersih = ? WHERE id_periode = ? AND id_pegawai = ?');
        $total = 0;

        foreach (ambilDetail($pdo, $idPeriode) as $d) {
            $bersih = hitungBersih((int) $d['pokok'], (int) $d['bonus'], (int) $d['potongan']);
            $update->execute([$bersih, $idPeriode, $d['id_pegawai']]);
            $total += $bersih;
        }
        ubahStatus($pdo, $idPeriode, 'Terhitung');
        return $total;
    });
}

// Terhitung -> Final
function finalkanPeriode(PDO $pdo, int $idPeriode, int $versi): void
{
    dalamTransaksi($pdo, function () use ($pdo, $idPeriode, $versi) {
        $periode = kunciPeriode($pdo, $idPeriode, $versi);
        if ($periode['status'] !== 'Terhitung') {
            throw new RuntimeException('Hitung gaji dulu sebelum difinalkan.');
        }
        ubahStatus($pdo, $idPeriode, 'Final');
    });
}
