<?php
$db_host = 'localhost';
$db_user = 'root';
$db_password = '';
$db_name = 'psbonline';

$koneksi = mysqli_connect($db_host, $db_user, $db_password, $db_name);

if (!$koneksi) {
    die("Koneksi ke Database gagal: " . mysqli_connect_error());
}

/**
 * Pastikan kolom terkait tes seleksi tersedia pada tabel pendaftaran.
 */
function ensure_tes_schema($koneksi)
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $cek_table = mysqli_query($koneksi, "SHOW TABLES LIKE 'pendaftaran'");
    if (!$cek_table || mysqli_num_rows($cek_table) === 0) {
        return;
    }

    $columns = [];
    $res = mysqli_query($koneksi, "SHOW COLUMNS FROM pendaftaran");
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $columns[$row['Field']] = true;
        }
    }

    if (!isset($columns['file_ktp'])) {
        mysqli_query($koneksi, "ALTER TABLE pendaftaran ADD COLUMN file_ktp VARCHAR(255) DEFAULT NULL AFTER file_kk");
    }
    if (!isset($columns['status_tes'])) {
        mysqli_query($koneksi, "ALTER TABLE pendaftaran ADD COLUMN status_tes ENUM('belum', 'sudah', 'dinilai') NOT NULL DEFAULT 'belum' AFTER catatan_revisi");
    }
    if (!isset($columns['jawaban_tes'])) {
        mysqli_query($koneksi, "ALTER TABLE pendaftaran ADD COLUMN jawaban_tes LONGTEXT DEFAULT NULL AFTER nilai_tes");
    }
    if (!isset($columns['waktu_tes'])) {
        mysqli_query($koneksi, "ALTER TABLE pendaftaran ADD COLUMN waktu_tes DATETIME DEFAULT NULL AFTER jawaban_tes");
    }
}

ensure_tes_schema($koneksi);
