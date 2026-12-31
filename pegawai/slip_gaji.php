<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cek_pegawai.php';

wajibRole('pegawai');
wajibPegawaiAktif($pdo);

$idPegawai = (int) ($_SESSION['id_pegawai'] ?? 0);
$idPeriode = filter_input(INPUT_GET, 'id_periode', FILTER_VALIDATE_INT);

if ($idPegawai <= 0 || !$idPeriode || $idPeriode <= 0) {
    http_response_code(400);
    exit('Permintaan slip gaji tidak valid.');
}

$sql = "
    SELECT
        pg.id_periode,
        pg.bulan,
        pg.tahun,
        pg.status,
        p.kode,
        dg.nama_saat_itu,
        dg.jabatan_saat_itu,
        dg.pokok,
        dg.bonus,
        dg.potongan,
        dg.bersih
    FROM detail_gaji AS dg
    INNER JOIN pegawai AS p
        ON p.id_pegawai = dg.id_pegawai
    INNER JOIN periode_gaji AS pg
        ON pg.id_periode = dg.id_periode
    WHERE dg.id_periode = :id_periode
      AND dg.id_pegawai = :id_pegawai
      AND pg.status = 'Final'
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    'id_periode' => $idPeriode,
    'id_pegawai' => $idPegawai
]);

$slip = $stmt->fetch();

if (!$slip) {
    http_response_code(404);
    exit('Slip gaji tidak ditemukan atau belum difinalisasi.');
}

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

$periode = $namaBulan[(int) $slip['bulan']] . ' ' . $slip['tahun'];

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
    <title>Slip Gaji | JejakGaji</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            padding: 30px 15px;
            color: #222;
        }

        .slip {
            max-width: 700px;
            margin: auto;
            padding: 35px;
            background: white;
            border: 1px solid #ddd;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #222;
            padding-bottom: 20px;
            margin-bottom: 25px;
        }

        .header h1 {
            margin-bottom: 5px;
        }

        .informasi {
            margin-bottom: 25px;
        }

        .informasi p {
            margin: 10px 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        th {
            background: #f1f1f1;
        }

        .nominal {
            text-align: right;
        }

        .total {
            font-weight: bold;
            background: #f1f1f1;
        }

        .aksi {
            max-width: 700px;
            margin: 20px auto;
            display: flex;
            gap: 10px;
        }

        .aksi a, .aksi button {
            padding: 11px 16px;
            border: none;
            border-radius: 5px;
            background: #333;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .slip {
                border: none;
                max-width: none;
            }

            .aksi {
                display: none;
            }
        }
    </style>
</head>

<body>

    <main class="slip">

        <header class="header">
            <h1>JEJAKGAJI</h1>
            <p>SLIP GAJI PEGAWAI</p>
            <h3><?= e($periode) ?></h3>
        </header>

        <section class="informasi">
            <p>
                <strong>Kode Pegawai:</strong>
                <?= e($slip['kode']) ?>
            </p>

            <p>
                <strong>Nama Pegawai:</strong>
                <?= e($slip['nama_saat_itu']) ?>
            </p>

            <p>
                <strong>Jabatan:</strong>
                <?= e($slip['jabatan_saat_itu']) ?>
            </p>

            <p>
                <strong>Periode Gaji:</strong>
                <?= e($periode) ?>
            </p>
        </section>

        <table>
            <thead>
                <tr>
                    <th>Keterangan</th>
                    <th class="nominal">Jumlah</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>Gaji Pokok</td>
                    <td class="nominal">
                        <?= rupiah((int) $slip['pokok']) ?>
                    </td>
                </tr>

                <tr>
                    <td>Bonus</td>
                    <td class="nominal">
                        <?= rupiah((int) $slip['bonus']) ?>
                    </td>
                </tr>

                <tr>
                    <td>Potongan</td>
                    <td class="nominal">
                        <?= rupiah((int) $slip['potongan']) ?>
                    </td>
                </tr>

                <tr class="total">
                    <td>Gaji Bersih</td>
                    <td class="nominal">
                        <?= rupiah((int) $slip['bersih']) ?>
                    </td>
                </tr>
            </tbody>
        </table>

        <p style="margin-top: 25px;">
            Slip gaji ini diterbitkan melalui sistem JejakGaji.
        </p>

    </main>

    <div class="aksi">
        <a href="riwayat_gaji.php">Kembali</a>
        <button type="button" onclick="window.print()">
            Cetak Slip Gaji
        </button>
    </div>

</body>
</html>
