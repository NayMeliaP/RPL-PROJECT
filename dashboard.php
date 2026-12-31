<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

wajibLogin();

$peran = $_SESSION['peran'] ?? '';
$username = $_SESSION['nama_pengguna'] ?? '';

if (!in_array($peran, ['pemilik', 'pegawai'], true)) {
    http_response_code(403);
    exit('Akses ditolak. Peran akun tidak valid.');
}

if ($peran === 'pemilik') {

    $stmt = $pdo->query(
        "SELECT
            id_pegawai,
            kode,
            nama,
            jabatan,
            aktif
         FROM pegawai
         ORDER BY nama ASC"
    );

    $pegawai = $stmt->fetchAll();

} else {

    $idPegawai = $_SESSION['id_pegawai'] ?? null;

    if ($idPegawai === null) {
        http_response_code(403);
        exit('Akses ditolak. Akun pegawai tidak memiliki data pegawai.');
    }

    $stmt = $pdo->prepare(
        "SELECT
            id_pegawai,
            kode,
            nama,
            jabatan,
            aktif
         FROM pegawai
         WHERE id_pegawai = :id_pegawai
         AND aktif = 1
         LIMIT 1"
    );

    $stmt->execute([
        'id_pegawai' => $idPegawai
    ]);

    $pegawai = $stmt->fetchAll();

    if (empty($pegawai)) {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header('Location: login.php');
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - JejakGaji</title>
</head>
<body>

    <h1>JejakGaji</h1>

    <h2>
        Selamat Datang,
        <?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>!
    </h2>

    <p>
        Peran:
        <?= htmlspecialchars($peran, ENT_QUOTES, 'UTF-8') ?>
    </p>

    <?php if ($peran === 'pemilik'): ?>

        <h3>Daftar Seluruh Pegawai</h3>

        <h3>Menu Pengelolaan Gaji</h3>

        <ul>
            <li><a href="gaji.php">Hitung Gaji</a></li>
            <li>
                <a href="pemilik/daftar_rekap.php">
                    Daftar Rekap Gaji
                </a>
            </li>
        </ul>

    <?php else: ?>

        <h3>Profil Saya</h3>

        <h3>Menu Pegawai</h3>

        <ul>
            <li>
                <a href="pegawai/riwayat_gaji.php">
                    Riwayat Gaji Saya
                </a>
            </li>
        </ul>

    <?php endif; ?>

    <?php if (count($pegawai) > 0): ?>

        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Kode Pegawai</th>
                    <th>Nama</th>
                    <th>Jabatan</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($pegawai as $p): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($p['kode'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($p['nama'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($p['jabatan'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= (int) $p['aktif'] === 1 ? 'Aktif' : 'Nonaktif' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php else: ?>

        <p>Data pegawai belum tersedia.</p>

    <?php endif; ?>

    <br>

    <a href="logout.php">Logout</a>

</body>
</html>
