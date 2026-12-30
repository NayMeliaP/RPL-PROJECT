<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/penggajian.php';

wajibRole('pemilik');

$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function e($teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

$error = '';
$salah = [];
$data = [];
$layanan = new LayananGaji($pdo);
$idPeriode = (int) ($_GET['periode'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Token tidak valid. Muat ulang halaman.');
    }

    $aksi = $_POST['aksi'] ?? '';
    $versi = (int) ($_POST['versi'] ?? 0);
    $data = (array) ($_POST['gaji'] ?? []);

    try {
        if ($aksi === 'buka') {
            $idPeriode = $layanan->bukaPeriode((int) $_POST['bulan'], (int) $_POST['tahun'])->id();
        } else {
            $layanan->muat($idPeriode);
            if ($aksi === 'simpan') {
                $layanan->simpanDraf($versi, $data);
            } elseif ($aksi === 'hitung') {
                $layanan->hitungSemua($versi, $data);
            } elseif ($aksi === 'sahkan') {
                $layanan->sahkan($versi, (int) ($_POST['jumlah'] ?? 0), (int) ($_POST['total'] ?? 0));
            }
        }
        header('Location: gaji.php?periode=' . $idPeriode);
        exit;
    } catch (IsianSalah $ex) {
        $salah = $ex->kesalahan;
        $error = implode(' ', array_merge(...array_values($salah)));
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $error = 'Gagal menyimpan ke database.';
    } catch (InvalidArgumentException | RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

$daftar = $pdo->query('SELECT * FROM periode_gaji ORDER BY tahun DESC, bulan DESC')->fetchAll();
$periode = null;
foreach ($daftar as $p) {
    if ((int) $p['id_periode'] === $idPeriode) {
        $periode = $p;
    }
}
$detail = [];
if ($periode && $layanan->muat($idPeriode)) {
    $detail = $layanan->rekap();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penggajian - JejakGaji</title>
</head>
<body>
    <h1>Penggajian</h1>
    <p><a href="dashboard.php">Kembali ke dashboard</a></p>

    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= e($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="gaji.php">
        <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
        <label>Bulan <input type="number" name="bulan" min="1" max="12" value="<?= date('n') ?>" required></label>
        <label>Tahun <input type="number" name="tahun" min="2000" max="2100" value="<?= date('Y') ?>" required></label>
        <button name="aksi" value="buka">Buka periode</button>
    </form>

    <ul>
        <?php foreach ($daftar as $p): ?>
            <li><a href="gaji.php?periode=<?= (int) $p['id_periode'] ?>"><?= (int) $p['bulan'] ?>/<?= (int) $p['tahun'] ?></a> (<?= e($p['status']) ?>)</li>
        <?php endforeach; ?>
    </ul>

    <?php if ($periode): $final = $periode['status'] === 'Final'; ?>
        <h2>Periode <?= (int) $periode['bulan'] ?>/<?= (int) $periode['tahun'] ?>: <?= e($periode['status']) ?></h2>

        <form method="POST" action="gaji.php?periode=<?= $idPeriode ?>">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
            <input type="hidden" name="versi" value="<?= (int) $periode['versi'] ?>">
            <table border="1" cellpadding="8" cellspacing="0">
                <tr><th>Nama</th><th>Jabatan</th><th>Gaji pokok</th><th>Bonus</th><th>Potongan</th><th>Gaji bersih</th></tr>
                <?php foreach ($detail as $d): $id = (int) $d['id_pegawai']; ?>
                    <tr>
                        <td><?= e($d['nama_saat_itu']) ?></td>
                        <td><?= e($d['jabatan_saat_itu']) ?></td>
                        <?php foreach (['pokok', 'bonus', 'potongan'] as $k): ?>
                            <td><input type="number" min="0" name="gaji[<?= $id ?>][<?= $k ?>]" value="<?= e($salah ? ($data[$id][$k] ?? '') : $d[$k]) ?>" required <?= $final ? 'disabled' : '' ?> <?= isset($salah[$id][$k]) ? 'style="border: 2px solid red;"' : '' ?>></td>
                        <?php endforeach; ?>
                        <td><?= $d['bersih'] === null ? '-' : 'Rp' . number_format((int) $d['bersih'], 0, ',', '.') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="2">Total</th>
                    <?php $total = array_sum(array_column($detail, 'bersih')); ?>
                    <?php foreach (['pokok', 'bonus', 'potongan'] as $k): ?>
                        <th>Rp<?= number_format(array_sum(array_column($detail, $k)), 0, ',', '.') ?></th>
                    <?php endforeach; ?>
                    <th><?= $periode['status'] === 'Draf' ? '-' : 'Rp' . number_format($total, 0, ',', '.') ?></th>
                </tr>
            </table>
            <?php if (!$final): ?>
                <p>
                    <button name="aksi" value="simpan">Simpan draf</button>
                    <button name="aksi" value="hitung">Hitung gaji</button>
                </p>
            <?php endif; ?>
        </form>

        <?php if ($periode['status'] === 'Terhitung'): ?>
            <form method="POST" action="gaji.php?periode=<?= $idPeriode ?>">
                <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">
                <input type="hidden" name="versi" value="<?= (int) $periode['versi'] ?>">
                <input type="hidden" name="jumlah" value="<?= count($detail) ?>">
                <input type="hidden" name="total" value="<?= $total ?>">
                <p><label><input type="checkbox" required> Saya sudah memeriksa periode <?= (int) $periode['bulan'] ?>/<?= (int) $periode['tahun'] ?>, <?= count($detail) ?> pegawai, total bersih Rp<?= number_format($total, 0, ',', '.') ?>. Setelah disahkan, data terkunci.</label></p>
                <button name="aksi" value="sahkan">Sahkan gaji</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
