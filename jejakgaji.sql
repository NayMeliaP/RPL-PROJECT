CREATE DATABASE IF NOT EXISTS jejakgaji
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE jejakgaji;

SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+00:00';

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS detail_gaji;
DROP TABLE IF EXISTS akun;
DROP TABLE IF EXISTS periode_gaji;
DROP TABLE IF EXISTS pegawai;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE pegawai (
    id_pegawai INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kode VARCHAR(30) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    jabatan VARCHAR(80) NOT NULL,
    gaji_pokok INT UNSIGNED NOT NULL,
    aktif TINYINT(1) NOT NULL DEFAULT 1,

    PRIMARY KEY (id_pegawai),
    UNIQUE KEY uq_pegawai_kode (kode),

    CONSTRAINT chk_pegawai_gaji_pokok
        CHECK (gaji_pokok > 0)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


CREATE TABLE periode_gaji (
    id_periode INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bulan TINYINT UNSIGNED NOT NULL,
    tahun SMALLINT UNSIGNED NOT NULL,
    status ENUM('Draf', 'Terhitung', 'Final')
        NOT NULL DEFAULT 'Draf',
    versi INT UNSIGNED NOT NULL DEFAULT 1,

    PRIMARY KEY (id_periode),
    UNIQUE KEY uq_periode_bulan_tahun (bulan, tahun),

    CONSTRAINT chk_periode_bulan
        CHECK (bulan BETWEEN 1 AND 12)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


CREATE TABLE akun (
    id_akun INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nama_pengguna VARCHAR(50) NOT NULL,
    hash_sandi VARCHAR(255) NOT NULL,
    peran VARCHAR(20) NOT NULL,
    aktif TINYINT UNSIGNED NOT NULL DEFAULT 1,
    id_pegawai INT UNSIGNED DEFAULT NULL,

    PRIMARY KEY (id_akun),
    UNIQUE KEY uq_akun_nama_pengguna (nama_pengguna),
    UNIQUE KEY uq_akun_id_pegawai (id_pegawai),

    CONSTRAINT fk_akun_pegawai
        FOREIGN KEY (id_pegawai)
        REFERENCES pegawai (id_pegawai)
        ON DELETE RESTRICT
        ON UPDATE CASCADE

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


CREATE TABLE detail_gaji (
    id_periode INT UNSIGNED NOT NULL,
    id_pegawai INT UNSIGNED NOT NULL,
    nama_saat_itu VARCHAR(100) NOT NULL,
    jabatan_saat_itu VARCHAR(80) NOT NULL,
    pokok INT UNSIGNED NOT NULL,
    bonus INT UNSIGNED NOT NULL DEFAULT 0,
    potongan INT UNSIGNED NOT NULL DEFAULT 0,
    bersih INT UNSIGNED DEFAULT NULL,

    PRIMARY KEY (id_periode, id_pegawai),
    KEY idx_detail_pegawai (id_pegawai),

    CONSTRAINT fk_detail_periode
        FOREIGN KEY (id_periode)
        REFERENCES periode_gaji (id_periode)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT fk_detail_pegawai
        FOREIGN KEY (id_pegawai)
        REFERENCES pegawai (id_pegawai)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,

    CONSTRAINT chk_detail_pokok
        CHECK (pokok > 0),

    CONSTRAINT chk_detail_bersih
        CHECK (bersih IS NULL OR bersih >= 0)

) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;


INSERT INTO pegawai
(id_pegawai, kode, nama, jabatan, gaji_pokok, aktif)
VALUES
(1, 'JG001', 'Andi Pratama', 'Barista 1', 2000000, 1),
(2, 'JG002', 'Budi Santoso', 'Barista 2', 2000000, 1),
(3, 'JG003', 'Citra Lestari', 'Kasir', 1900000, 1),
(4, 'JG004', 'Dewi Anggraini', 'Juru Masak', 2100000, 1);


INSERT INTO akun
(id_akun, nama_pengguna, hash_sandi, peran, aktif, id_pegawai)
VALUES
(1, 'owner', '$2y$10$cD/pR7MV9hCMVHYE.AatBeP2luuNmMXvGCWy8RKq8fM2Ldct3tA46', 'pemilik', 1, NULL),
(2, 'pegawai1', '$2y$10$hSz8/A.YwMw366ACA17KJuPWFbVWu0bAd34fk/5.f9qvZEEt6JBwO', 'pegawai', 1, 1),
(3, 'pegawai2', '$2y$10$kkSQCQCkJvH4EI4kie2VHuwMCkdICt3h/3uDtU9bu6Z4iySGHRRGS', 'pegawai', 1, 2),
(4, 'pegawai3', '$2y$10$QlcVMLnCosVUwBaRnoYpL.KX.KuBW7oGopaOjYhKNcWXGlzdFupxa', 'pegawai', 1, 3),
(5, 'pegawai4', '$2y$10$lHeXmqi28Vj6u7VdhetVj.kMi73fzpYSs3mYNuFoLvor1sA.LbHBC', 'pegawai', 1, 4);
