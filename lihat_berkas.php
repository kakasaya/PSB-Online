<?php
session_start();
require 'config.php';
global $koneksi;

// 1. Pastikan pengguna sudah login
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    exit('Silakan login terlebih dahulu.');
}

$pendaftaran_id = (int)($_GET['id'] ?? 0);
$jenis = $_GET['jenis'] ?? '';

// 2. Daftar jenis berkas yang diizinkan dan nama kolomnya di database
$kolom_berkas = [
    'foto'   => 'file_foto',
    'kk'     => 'file_kk',
    'ktp'    => 'file_ktp',
    'akta'   => 'file_akta',
    'ijazah' => 'file_ijazah',
];

if ($pendaftaran_id <= 0 || !isset($kolom_berkas[$jenis])) {
    http_response_code(400);
    exit('Permintaan berkas tidak valid.');
}

$kolom = $kolom_berkas[$jenis];

// 3. Ambil data pendaftaran dari database
$query = mysqli_query($koneksi, "SELECT user_id, $kolom AS nama_file FROM pendaftaran WHERE id = '$pendaftaran_id' LIMIT 1");
$data = $query ? mysqli_fetch_assoc($query) : null;

if (!$data || empty($data['nama_file'])) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

// 4. Cek hak akses: guru/admin boleh lihat semua, siswa hanya boleh lihat miliknya sendiri
$role = $_SESSION['role'] ?? '';
$is_guru = ($role === 'guru' || $role === 'admin');
$is_pemilik = ($role === 'siswa' && (int)$data['user_id'] === (int)$_SESSION['user_id']);

if (!$is_guru && !$is_pemilik) {
    http_response_code(403);
    exit('Anda tidak memiliki izin untuk membuka berkas ini.');
}

// 5. Susun lokasi file dan cegah path traversal (..)
$nama_file = str_replace('\\', '/', $data['nama_file']);
if (str_contains($nama_file, '..')) {
    http_response_code(400);
    exit('Nama file tidak valid.');
}

$file_path = __DIR__ . '/uploads/' . ltrim($nama_file, '/');
if (!is_file($file_path)) {
    http_response_code(404);
    exit('File fisik tidak ditemukan di server.');
}

// 6. Deteksi tipe MIME asli file dan tampilkan secara aman di browser
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = $finfo ? finfo_file($finfo, $file_path) : 'application/octet-stream';
if ($finfo) {
    finfo_close($finfo);
}

$allowed_mimes = ['image/jpeg', 'image/png', 'application/pdf'];
if (!in_array($mime, $allowed_mimes, true)) {
    http_response_code(403);
    exit('Tipe file tidak diizinkan.');
}

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($file_path));
header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
header('X-Content-Type-Options: nosniff');
readfile($file_path);
exit();
