<?php
declare(strict_types=1);

function wajibPegawaiAktif(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM akun a
         INNER JOIN pegawai p ON p.id_pegawai = a.id_pegawai
         WHERE a.id_akun = ? AND a.id_pegawai = ? AND a.aktif = 1 AND p.aktif = 1'
    );
    $stmt->execute([$_SESSION['id_akun'] ?? 0, $_SESSION['id_pegawai'] ?? 0]);

    if (!$stmt->fetchColumn()) {
        $_SESSION = [];
        session_destroy();
        header('Location: ../login.php');
        exit;
    }
}
