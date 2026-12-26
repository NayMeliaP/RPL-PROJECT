<?php
declare(strict_types=1);

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa apakah pengguna sudah login
function sudahLogin(): bool
{
    return isset($_SESSION['id_akun']);
}

// Memastikan pengguna sudah login
function wajibLogin(): void
{
    if (!sudahLogin()) {
        header('Location: login.php');
        exit;
    }
}

// Memeriksa hak akses berdasarkan peran
function wajibRole(string $peran): void
{
    wajibLogin();

    if (($_SESSION['peran'] ?? '') !== $peran) {
        http_response_code(403);
        exit('Akses ditolak. Kamu tidak memiliki izin.');
    }
}
