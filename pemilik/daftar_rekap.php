<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

wajibRole('pemilik');

$sql = "
    SELECT
        id_periode,
        bulan,
        tahun,
        status
    FROM periode_gaji
    WHERE status IN ('Terhitung', 'Final')
    ORDER BY tahun DESC, bulan DESC
";

$stmt = $pdo->query($sql);
$daftarPeriode = $stmt->fetchAll();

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
    <title>Daftar Rekap Gaji | JejakGaji</title>
</head>
<body>

    <h1>Daftar Rekap Gaji</h1>
    <p>Pilih periode untuk melihat rekap penggajian pegawai.</p>

    <?php if (empty($daftarPeriode)): ?>

        <p>Belum ada periode gaji yang selesai dihitung.</p>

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
                <?php foreach ($daftarPeriode as $index => $periode): ?>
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

                        <td>
                            <?= htmlspecialchars(
                                $periode['status'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>
                        </td>

                        <td>
                            <a href="rekap_gaji.php?id_periode=<?= (int) $periode['id_periode'] ?>">
                                Lihat Rekap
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
