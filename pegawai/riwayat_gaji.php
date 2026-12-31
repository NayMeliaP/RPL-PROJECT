<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cek_pegawai.php';

wajibRole('pegawai');
wajibPegawaiAktif($pdo);

$idPegawai = (int) ($_SESSION['id_pegawai'] ?? 0);

if ($idPegawai <= 0) {
    http_response_code(403);
    exit('Akun pegawai tidak terhubung dengan data pegawai.');
}

$sql = "
    SELECT
        pg.id_periode,
        pg.bulan,
        pg.tahun,
        pg.status
    FROM periode_gaji AS pg
    INNER JOIN detail_gaji AS dg
        ON dg.id_periode = pg.id_periode
    WHERE dg.id_pegawai = :id_pegawai
      AND pg.status = 'Final'
    ORDER BY pg.tahun DESC, pg.bulan DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id_pegawai' => $idPegawai]);
$riwayat = $stmt->fetchAll();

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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Gaji Pegawai | JejakGaji</title>
</head>
<body>

    <h1>Riwayat Gaji</h1>
    <p>Daftar periode gaji yang telah difinalisasi.</p>

    <?php if (empty($riwayat)): ?>
        <p>Belum ada slip gaji yang disahkan.</p>
    <?php else: ?>
        <table border="1" cellpadding="10" cellspacing="0">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Periode</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($riwayat as $index => $periode): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td>
                            <?= htmlspecialchars(
                                $namaBulan[(int) $periode['bulan']],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                            <?= (int) $periode['tahun'] ?>
                        </td>
                        <td><?= htmlspecialchars($periode['status']) ?></td>
                        <td>
                            <a href="slip_gaji.php?id_periode=<?= (int) $periode['id_periode'] ?>">
                                Lihat Slip Gaji
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p><a href="../dashboard.php">Kembali ke Dashboard</a></p>

</body>
</html>
