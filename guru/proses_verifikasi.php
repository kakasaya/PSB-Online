<?php
session_start();
require '../config.php';
global $koneksi;

// Pastikan user sudah login dan memiliki role guru atau admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'guru' && $_SESSION['role'] !== 'admin')) {
    $_SESSION['pesan-gagal'] = "Akses ditolak! Anda harus login sebagai Guru / Admin.";
    header("Location: ../login.php");
    exit();
}

// Fitur Hapus Pendaftar (jika diakses via GET action=hapus)
if (isset($_GET['action']) && $_GET['action'] === 'hapus' && isset($_GET['id'])) {
    $id_hapus = (int)$_GET['id'];

    // Ambil data file untuk dihapus dari folder uploads
    $q_berkas = mysqli_query($koneksi, "SELECT file_kk, file_ktp, file_akta, file_ijazah, file_foto, no_pendaftaran FROM pendaftaran WHERE id = '$id_hapus'");
    if ($row_berkas = mysqli_fetch_assoc($q_berkas)) {
        $upload_dir = '../uploads/';
        $files = [$row_berkas['file_kk'], $row_berkas['file_ktp'], $row_berkas['file_akta'], $row_berkas['file_ijazah'], $row_berkas['file_foto']];
        foreach ($files as $f) {
            if (!empty($f) && file_exists($upload_dir . $f)) {
                @unlink($upload_dir . $f);
            }
        }

        $del = mysqli_query($koneksi, "DELETE FROM pendaftaran WHERE id = '$id_hapus'");
        if ($del) {
            $_SESSION['pesan-sukses'] = "Data pendaftar " . htmlspecialchars($row_berkas['no_pendaftaran']) . " berhasil dihapus!";
        } else {
            $_SESSION['pesan-gagal'] = "Gagal menghapus data: " . mysqli_error($koneksi);
        }
    } else {
        $_SESSION['pesan-gagal'] = "Data pendaftar tidak ditemukan.";
    }

    header("Location: dashboard.php");
    exit();
}

// Proses Simpan Verifikasi & Seleksi (POST)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

$pendaftaran_id = (int)($_POST['pendaftaran_id'] ?? 0);
if ($pendaftaran_id <= 0) {
    $_SESSION['pesan-gagal'] = "ID Pendaftaran tidak valid.";
    header("Location: dashboard.php");
    exit();
}

// Cek keberadaan data
$cek = mysqli_query($koneksi, "SELECT p.*, u.nama_lengkap FROM pendaftaran p JOIN users u ON p.user_id = u.id WHERE p.id = '$pendaftaran_id'");
$data_pendaftar = mysqli_fetch_assoc($cek);
if (!$data_pendaftar) {
    $_SESSION['pesan-gagal'] = "Data pendaftar tidak ditemukan.";
    header("Location: dashboard.php");
    exit();
}

$status_berkas    = mysqli_real_escape_string($koneksi, trim($_POST['status_berkas'] ?? 'pending'));
$catatan_revisi   = mysqli_real_escape_string($koneksi, trim($_POST['catatan_revisi'] ?? ''));
$nilai_tes_raw    = trim($_POST['nilai_tes'] ?? '');
$status_kelulusan = mysqli_real_escape_string($koneksi, trim($_POST['status_kelulusan'] ?? 'pending'));

$status_tes_baru  = $data_pendaftar['status_tes'] ?? 'belum';
if ($nilai_tes_raw !== '' && is_numeric($nilai_tes_raw)) {
    $nilai_tes = (int)$nilai_tes_raw;
    if ($nilai_tes < 0) $nilai_tes = 0;
    if ($nilai_tes > 100) $nilai_tes = 100;
    $status_tes_baru = 'dinilai';
} else {
    $nilai_tes = (int)($data_pendaftar['nilai_tes'] ?? 0);
}

// Validasi status berkas
$allowed_berkas = ['pending', 'revisi', 'diterima'];
if (!in_array($status_berkas, $allowed_berkas)) {
    $status_berkas = 'pending';
}

// Validasi status kelulusan
$allowed_kelulusan = ['pending', 'lulus', 'tidak_lulus'];
if (!in_array($status_kelulusan, $allowed_kelulusan)) {
    $status_kelulusan = 'pending';
}

// Jika status berkas bukan revisi dan diterima, kita bisa tetap simpan catatan atau kosongkan
if ($status_berkas === 'diterima') {
    // Opsional: bersihkan catatan revisi jika berkas sudah diterima
    $catatan_revisi = '';
}

$update_query = "UPDATE pendaftaran SET 
    status_berkas = '$status_berkas',
    catatan_revisi = '$catatan_revisi',
    status_tes = '$status_tes_baru',
    nilai_tes = '$nilai_tes',
    status_kelulusan = '$status_kelulusan',
    updated_at = NOW() 
WHERE id = '$pendaftaran_id'";

if (mysqli_query($koneksi, $update_query)) {
    $_SESSION['pesan-sukses'] = "Hasil verifikasi dan seleksi untuk <strong>" . htmlspecialchars($data_pendaftar['nama_lengkap']) . " (" . htmlspecialchars($data_pendaftar['no_pendaftaran']) . ")</strong> berhasil disimpan!";
} else {
    $_SESSION['pesan-gagal'] = "Terjadi kesalahan saat menyimpan verifikasi: " . mysqli_error($koneksi);
}

// Arahkan kembali ke halaman verifikasi atau dashboard sesuai tombol submit
if (isset($_POST['simpan_kembali'])) {
    header("Location: dashboard.php");
} else {
    header("Location: verifikasi.php?id=" . $pendaftaran_id);
}
exit();