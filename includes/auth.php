<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sudahLogin(): bool
{
    return isset($_SESSION['id_akun']);
}

function wajibLogin(): void
{
    if (!sudahLogin()) {
        header('Location: /RPL-PROJECT/login.php');
        exit;
    }
}

function wajibRole(string $peran): void
{
    wajibLogin();

    if (($_SESSION['peran'] ?? '') !== $peran) {
        http_response_code(403);
        exit('Akses ditolak. Kamu tidak memiliki izin.');
    }
}
