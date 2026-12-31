<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

wajibRole('pemilik');

$idPeriode = filter_input(INPUT_GET, 'id_periode', FILTER_VALIDATE_INT);

if (!$idPeriode || $idPeriode <= 0) {
    http_response_code(400);
    exit('Periode gaji tidak valid.');
}

$sql = "
    SELECT
        pg.id_periode,
        pg.bulan,
        pg.tahun,
        pg.status,
        dg.id_pegawai,
        dg.nama_saat_itu,
        dg.jabatan_saat_itu,
        dg.pokok,
        dg.bonus,
        dg.potongan,
        dg.bersih
    FROM periode_gaji AS pg
    INNER JOIN detail_gaji AS dg
        ON dg.id_periode = pg.id_periode
    WHERE pg.id_periode = :id_periode
      AND pg.status IN ('Terhitung', 'Final')
    ORDER BY dg.id_pegawai ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id_periode' => $idPeriode]);

$dataGaji = $stmt->fetchAll();

if (empty($dataGaji)) {
    http_response_code(404);
    exit('Rekap gaji tidak ditemukan atau belum dihitung.');
}

$periodeData = $dataGaji[0];

$namaBulan = [
    1 => 'Januari',
    2 => 'Februari',
    3 => 'Maret',
    4 => 'April',
    5 => 'Mei',
    6 => 'Juni',
    7 => 'Juli',
    8 => 'Agustus',
    9 => 'September',
    10 => 'Oktober',
    11 => 'November',
    12 => 'Desember'
];

$periode = $namaBulan[(int) $periodeData['bulan']]
    . ' ' . $periodeData['tahun'];

$totalPokok = 0;
$totalBonus = 0;
$totalPotongan = 0;
$totalBersih = 0;

foreach ($dataGaji as $pegawai) {
    $totalPokok += (int) $pegawai['pokok'];
    $totalBonus += (int) $pegawai['bonus'];
    $totalPotongan += (int) $pegawai['potongan'];
    $totalBersih += (int) $pegawai['bersih'];
}

function rupiah(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

function e(string $nilai): string
{
    return htmlspecialchars($nilai, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Gaji Pemilik | JejakGaji</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            color: #222;
            margin: 0;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
            background: white;
            padding: 30px;
            border: 1px solid #ddd;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #222;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .info {
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 11px;
        }

        th {
            background: #eee;
        }

        .angka {
            text-align: right;
            white-space: nowrap;
        }

        .total {
            font-weight: bold;
            background: #eee;
        }

        .aksi {
            margin-top: 20px;
        }

        .aksi a, .aksi button {
            display: inline-block;
            padding: 11px 16px;
            background: #333;
            color: white;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .container {
                border: none;
            }

            .aksi {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="header">
        <h1>JEJAKGAJI</h1>
        <h2>REKAP PENGGAJIAN PEGAWAI</h2>
        <p>Periode <?= e($periode) ?></p>
    </header>

    <section class="info">
        <p>
            <strong>Status Periode:</strong>
            <?= e($periodeData['status']) ?>
        </p>

        <p>
            <strong>Jumlah Pegawai:</strong>
            <?= count($dataGaji) ?> orang
        </p>
    </section>

    <table>
        <thead>
            <tr>
                <th>No.</th>
                <th>Nama Pegawai</th>
                <th>Jabatan</th>
                <th>Gaji Pokok</th>
                <th>Bonus</th>
                <th>Potongan</th>
                <th>Gaji Bersih</th>
            </tr>
        </thead>

        <tbody>
            <?php foreach ($dataGaji as $index => $pegawai): ?>
                <tr>
                    <td><?= $index + 1 ?></td>
                    <td><?= e($pegawai['nama_saat_itu']) ?></td>
                    <td><?= e($pegawai['jabatan_saat_itu']) ?></td>
                    <td class="angka"><?= rupiah((int) $pegawai['pokok']) ?></td>
                    <td class="angka"><?= rupiah((int) $pegawai['bonus']) ?></td>
                    <td class="angka"><?= rupiah((int) $pegawai['potongan']) ?></td>
                    <td class="angka"><?= rupiah((int) $pegawai['bersih']) ?></td>
                </tr>
            <?php endforeach; ?>

            <tr class="total">
                <td colspan="3">TOTAL</td>
                <td class="angka"><?= rupiah($totalPokok) ?></td>
                <td class="angka"><?= rupiah($totalBonus) ?></td>
                <td class="angka"><?= rupiah($totalPotongan) ?></td>
                <td class="angka"><?= rupiah($totalBersih) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="aksi">
        <a href="../dashboard.php">Kembali</a>
        <button type="button" onclick="window.print()">
            Cetak Rekap Gaji
        </button>
    </div>

</div>

</body>
</html>
