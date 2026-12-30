<?php
declare(strict_types=1);

// Logika penggajian JejakGaji (mengikuti Class Diagram Gambar 3.3)

class IsianSalah extends InvalidArgumentException
{
    // [id_pegawai][kolom] => pesan
    public function __construct(public array $kesalahan)
    {
        parent::__construct('Periksa isian yang ditandai.');
    }
}

class DetailGaji
{
    private const MAKS = 1000000000;
    private array $kesalahan = [];
    private array $nilai = [];

    public function __construct(private string $nama, array $input)
    {
        foreach (['pokok' => 1, 'bonus' => 0, 'potongan' => 0] as $kolom => $min) {
            $teks = trim((string) ($input[$kolom] ?? ''));
            if (!ctype_digit($teks) || (int) $teks < $min || (int) $teks > self::MAKS) {
                $this->kesalahan[$kolom] = "$kolom {$this->nama} harus rupiah bulat minimal $min.";
            } else {
                $this->nilai[$kolom] = (int) $teks;
            }
        }
        if (!$this->kesalahan && $this->nilai['potongan'] > $this->nilai['pokok'] + $this->nilai['bonus']) {
            $this->kesalahan['potongan'] = "Potongan {$this->nama} melebihi gaji pokok + bonus.";
        }
    }

    public function validasi(): bool
    {
        return !$this->kesalahan;
    }

    public function kesalahan(): array
    {
        return $this->kesalahan;
    }

    public function nilai(): array
    {
        return $this->nilai;
    }

    public function hitungBersih(): int
    {
        if (!$this->validasi()) {
            throw new InvalidArgumentException('Data gaji belum valid.');
        }
        return $this->nilai['pokok'] + $this->nilai['bonus'] - $this->nilai['potongan'];
    }
}

class PeriodeGaji
{
    public function __construct(
        private int $id,
        private int $bulan,
        private int $tahun,
        private string $status,
        private int $versi
    ) {
    }

    public function id(): int { return $this->id; }
    public function bulan(): int { return $this->bulan; }
    public function tahun(): int { return $this->tahun; }
    public function status(): string { return $this->status; }
    public function versi(): int { return $this->versi; }

    // Tolak jika Final atau rekap yang dibuka sudah basi
    public function periksa(int $versi): void
    {
        if ($this->status === 'Final') {
            throw new RuntimeException('Periode sudah Final dan tidak bisa diubah.');
        }
        if ($this->versi !== $versi) {
            throw new RuntimeException('Data sudah berubah. Periksa rekap terbaru.');
        }
    }

    public function koreksi(): void
    {
        $this->status = 'Draf';
    }

    public function terhitung(): void
    {
        $this->status = 'Terhitung';
    }

    public function sahkan(int $versi): bool
    {
        $this->periksa($versi);
        if ($this->status !== 'Terhitung') {
            throw new RuntimeException('Hitung gaji dulu sebelum disahkan.');
        }
        $this->status = 'Final';
        return true;
    }
}

class LayananGaji
{
    private ?PeriodeGaji $periode = null;

    public function __construct(private PDO $pdo)
    {
    }

    private function transaksi(callable $aksi)
    {
        if ($this->pdo->inTransaction()) {
            return $aksi();
        }
        $this->pdo->beginTransaction();
        try {
            $hasil = $aksi();
            $this->pdo->commit();
            return $hasil;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function query(string $sql, array $param = []): PDOStatement
    {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($param);
        return $stmt;
    }

    public function muat(int $id, bool $kunci = false): ?PeriodeGaji
    {
        $p = $this->query(
            'SELECT * FROM periode_gaji WHERE id_periode = ?' . ($kunci ? ' FOR UPDATE' : ''),
            [$id]
        )->fetch();

        return $this->periode = $p ? new PeriodeGaji(
            (int) $p['id_periode'], (int) $p['bulan'], (int) $p['tahun'], $p['status'], (int) $p['versi']
        ) : null;
    }

    private function kunci(): PeriodeGaji
    {
        if (!$this->periode || !$this->muat($this->periode->id(), true)) {
            throw new RuntimeException('Periode tidak ditemukan.');
        }
        return $this->periode;
    }

    private function simpanStatus(): void
    {
        $this->query(
            'UPDATE periode_gaji SET status = ?, versi = versi + 1 WHERE id_periode = ?',
            [$this->periode->status(), $this->periode->id()]
        );
    }

    // Buka periode yang sudah ada, atau buat Draf baru
    public function bukaPeriode(int $bulan, int $tahun): PeriodeGaji
    {
        if ($bulan < 1 || $bulan > 12 || $tahun < 2000 || $tahun > 2100) {
            throw new InvalidArgumentException('Bulan atau tahun tidak valid.');
        }

        return $this->transaksi(function () use ($bulan, $tahun) {
            $id = $this->query(
                'SELECT id_periode FROM periode_gaji WHERE bulan = ? AND tahun = ?',
                [$bulan, $tahun]
            )->fetchColumn();

            if (!$id) {
                $ada = $this->query('SELECT COUNT(*) FROM pegawai WHERE aktif = 1')->fetchColumn();
                if (!$ada) {
                    throw new RuntimeException('Tidak ada pegawai aktif.');
                }
                $this->query('INSERT INTO periode_gaji (bulan, tahun) VALUES (?, ?)', [$bulan, $tahun]);
                $id = $this->pdo->lastInsertId();
                $this->query(
                    'INSERT INTO detail_gaji (id_periode, id_pegawai, nama_saat_itu, jabatan_saat_itu, pokok)
                     SELECT ?, id_pegawai, nama, jabatan, gaji_pokok FROM pegawai WHERE aktif = 1',
                    [$id]
                );
            }
            return $this->muat((int) $id);
        });
    }

    public function rekap(): array
    {
        return $this->query(
            'SELECT * FROM detail_gaji WHERE id_periode = ? ORDER BY id_pegawai',
            [$this->periode->id()]
        )->fetchAll();
    }

    // Validasi semua baris dulu; tidak ada yang disimpan jika satu saja salah
    private function periksaIsian(array $data): array
    {
        $baris = $this->rekap();
        if (count($data) !== count($baris)) {
            throw new InvalidArgumentException('Daftar pegawai tidak sesuai. Muat ulang halaman.');
        }
        $sah = $salah = [];
        foreach ($baris as $d) {
            $id = (int) $d['id_pegawai'];
            $detail = new DetailGaji($d['nama_saat_itu'], (array) ($data[$id] ?? []));
            if ($detail->validasi()) {
                $sah[$id] = $detail;
            } else {
                $salah[$id] = $detail->kesalahan();
            }
        }
        if ($salah) {
            throw new IsianSalah($salah);
        }
        return $sah;
    }

    private function tulis(array $daftar, bool $hitung): void
    {
        foreach ($daftar as $id => $detail) {
            $n = $detail->nilai();
            $this->query(
                'UPDATE detail_gaji SET pokok = ?, bonus = ?, potongan = ?, bersih = ?
                 WHERE id_periode = ? AND id_pegawai = ?',
                [$n['pokok'], $n['bonus'], $n['potongan'], $hitung ? $detail->hitungBersih() : null,
                 $this->periode->id(), $id]
            );
        }
        $this->simpanStatus(); // versi naik satu kali per perubahan
    }

    public function simpanDraf(int $versi, array $data): bool
    {
        return $this->transaksi(function () use ($versi, $data) {
            $this->kunci()->periksa($versi);
            $sah = $this->periksaIsian($data);
            $this->periode->koreksi();
            $this->tulis($sah, false);
            return true;
        });
    }

    public function hitungSemua(int $versi, array $data): array
    {
        return $this->transaksi(function () use ($versi, $data) {
            $this->kunci()->periksa($versi);
            $sah = $this->periksaIsian($data);
            $this->periode->terhitung();
            $this->tulis($sah, true);
            return $this->rekap();
        });
    }

    // Jumlah pegawai dan total yang dikonfirmasi harus sama dengan data terbaru
    public function sahkan(int $versi, int $jumlah, int $total): bool
    {
        return $this->transaksi(function () use ($versi, $jumlah, $total) {
            $this->kunci()->sahkan($versi);
            $rekap = $this->rekap();
            if (count($rekap) !== $jumlah || array_sum(array_column($rekap, 'bersih')) != $total) {
                throw new RuntimeException('Rekap tidak sesuai. Periksa rekap terbaru.');
            }
            $this->simpanStatus();
            return true;
        });
    }
}
