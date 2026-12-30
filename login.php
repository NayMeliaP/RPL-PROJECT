<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

if (sudahLogin()) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT
                a.id_akun,
                a.nama_pengguna,
                a.hash_sandi,
                a.peran,
                a.aktif,
                a.id_pegawai,
                p.aktif AS pegawai_aktif
            FROM akun a
            LEFT JOIN pegawai p
                ON a.id_pegawai = p.id_pegawai
            WHERE a.nama_pengguna = :nama_pengguna
            LIMIT 1"
        );

        $stmt->execute([
            'nama_pengguna' => $login
        ]);

        $akun = $stmt->fetch();

        if (
            $akun &&
            password_verify($password, $akun['hash_sandi'])
        ) {
            if ((int) $akun['aktif'] !== 1) {
                $error = 'Akun kamu sedang dinonaktifkan.';
            } elseif (
                $akun['peran'] === 'pegawai' &&
                (
                    $akun['id_pegawai'] === null ||
                    (int) $akun['pegawai_aktif'] !== 1
                )
            ) {
                $error = 'Status pegawai kamu sedang nonaktif.';
            } elseif (
                !in_array($akun['peran'], ['pemilik', 'pegawai'], true)
            ) {
                $error = 'Peran akun tidak valid.';
            } elseif (
                $akun['peran'] === 'pemilik' &&
                $akun['id_pegawai'] !== null
            ) {
                $error = 'Data akun pemilik tidak valid.';
            } else {
                session_regenerate_id(true);

                $_SESSION['id_akun'] = (int) $akun['id_akun'];
                $_SESSION['nama_pengguna'] = $akun['nama_pengguna'];
                $_SESSION['peran'] = $akun['peran'];
                $_SESSION['id_pegawai'] = $akun['id_pegawai'] !== null
                    ? (int) $akun['id_pegawai']
                    : null;

                header('Location: dashboard.php');
                exit;
            }
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - JejakGaji</title>
</head>
<body>

    <h1>JejakGaji</h1>
    <h2>Login Akun</h2>

    <?php if ($error !== ''): ?>
        <p style="color: red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">
        <div>
            <label for="login">Username</label><br>
            <input
                type="text"
                id="login"
                name="login"
                required
                autocomplete="username"
            >
        </div>

        <br>

        <div>
            <label for="password">Password</label><br>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
            >
        </div>

        <br>

        <button type="submit">Masuk</button>
    </form>

</body>
</html>
