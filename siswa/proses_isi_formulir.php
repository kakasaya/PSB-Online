<?php
session_start();
require '../config.php';
global $koneksi;

// Pastikan user sudah login dan perannya adalah siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    $_SESSION['pesan-gagal'] = "Silakan login terlebih dahulu sebagai siswa!";
    header("Location: ../login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Ambil data pendaftaran yang sudah ada jika ada
$query_cek = "SELECT * FROM pendaftaran WHERE user_id = '$user_id' LIMIT 1";
$result_cek = mysqli_query($koneksi, $query_cek);
$pendaftaran = mysqli_fetch_assoc($result_cek);

// Jika berkas sudah diterima, pendaftaran dikunci dari perubahan
if ($pendaftaran && $pendaftaran['status_berkas'] === 'diterima') {
    $_SESSION['pesan-gagal'] = "Data pendaftaran Anda sudah diverifikasi dan berstatus Diterima. Data tidak dapat diubah lagi.";
    header("Location: dashboard.php");
    exit();
}

// Ambil dan bersihkan data input form
$nama_lengkap  = mysqli_real_escape_string($koneksi, trim($_POST['nama_lengkap'] ?? ''));
$nisn          = mysqli_real_escape_string($koneksi, trim($_POST['nisn'] ?? ''));
$nik           = mysqli_real_escape_string($koneksi, trim($_POST['nik'] ?? ''));
$tempat_lahir  = mysqli_real_escape_string($koneksi, trim($_POST['tempat_lahir'] ?? ''));
$tanggal_lahir = mysqli_real_escape_string($koneksi, trim($_POST['tanggal_lahir'] ?? ''));
$jenis_kelamin = mysqli_real_escape_string($koneksi, trim($_POST['jenis_kelamin'] ?? ''));
$alamat        = mysqli_real_escape_string($koneksi, trim($_POST['alamat'] ?? ''));
$nama_ayah     = mysqli_real_escape_string($koneksi, trim($_POST['nama_ayah'] ?? ''));
$nama_ibu      = mysqli_real_escape_string($koneksi, trim($_POST['nama_ibu'] ?? ''));
$no_hp_ortu    = mysqli_real_escape_string($koneksi, trim($_POST['no_hp_ortu'] ?? ''));

// Update nama lengkap pada tabel users jika diedit
if (!empty($nama_lengkap)) {
    mysqli_query($koneksi, "UPDATE users SET nama_lengkap = '$nama_lengkap' WHERE id = '$user_id'");
    $_SESSION['nama_lengkap'] = $nama_lengkap;
}

// Validasi data penting
if (empty($nisn) || empty($nik) || empty($tempat_lahir) || empty($tanggal_lahir) || empty($jenis_kelamin) || empty($alamat) || empty($nama_ayah) || empty($nama_ibu) || empty($no_hp_ortu)) {
    $_SESSION['pesan-gagal'] = "Semua kolom formulir wajib diisi dengan lengkap!";
    header("Location: isi_formulir.php");
    exit();
}

// Persiapkan direktori upload
$upload_dir = '../uploads/';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Fungsi bantu upload berkas
function proses_upload_file($field_name, $prefix, $user_id, $allowed_ext, $existing_file, $is_required)
{
    global $upload_dir;

    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] === UPLOAD_ERR_NO_FILE) {
        if ($is_required && empty($existing_file)) {
            return ['status' => false, 'error' => "Berkas $field_name wajib diunggah."];
        }
        return ['status' => true, 'filename' => $existing_file];
    }

    $file = $_FILES[$field_name];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['status' => false, 'error' => "Gagal mengunggah berkas $field_name (Kode error: {$file['error']})."];
    }

    // Cek ukuran file (maksimal 2MB)
    $max_size = 2 * 1024 * 1024;
    if ($file['size'] > $max_size) {
        return ['status' => false, 'error' => "Ukuran berkas $field_name melebihi batas maksimal 2MB."];
    }

    // Cek ekstensi file
    $file_info = pathinfo($file['name']);
    $ext = strtolower($file_info['extension'] ?? '');

    if (!in_array($ext, $allowed_ext)) {
        $allowed_str = implode(', ', $allowed_ext);
        return ['status' => false, 'error' => "Format berkas $field_name tidak diizinkan. Gunakan format: $allowed_str."];
    }

    // Nama file baru yang unik dan aman
    $new_filename = $prefix . '_' . $user_id . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
    $target_path = $upload_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        // Hapus file lama jika ada dan file baru berhasil dipindahkan
        if (!empty($existing_file) && file_exists($upload_dir . $existing_file) && $existing_file !== $new_filename) {
            @unlink($upload_dir . $existing_file);
        }
        return ['status' => true, 'filename' => $new_filename];
    } else {
        return ['status' => false, 'error' => "Terjadi kesalahan saat memindahkan berkas $field_name ke server."];
    }
}

$is_new = empty($pendaftaran);

$existing_kk     = $pendaftaran['file_kk'] ?? null;
$existing_akta   = $pendaftaran['file_akta'] ?? null;
$existing_ijazah = $pendaftaran['file_ijazah'] ?? null;
$existing_foto   = $pendaftaran['file_foto'] ?? null;

$upload_kk     = proses_upload_file('file_kk', 'kk', $user_id, ['pdf', 'jpg', 'jpeg', 'png'], $existing_kk, $is_new);
$upload_akta   = proses_upload_file('file_akta', 'akta', $user_id, ['pdf', 'jpg', 'jpeg', 'png'], $existing_akta, $is_new);
$upload_ijazah = proses_upload_file('file_ijazah', 'ijazah', $user_id, ['pdf', 'jpg', 'jpeg', 'png'], $existing_ijazah, $is_new);
$upload_foto   = proses_upload_file('file_foto', 'foto', $user_id, ['jpg', 'jpeg', 'png'], $existing_foto, $is_new);

// Cek error upload
if (!$upload_kk['status']) {
    $_SESSION['pesan-gagal'] = "Kartu Keluarga: " . $upload_kk['error'];
    header("Location: isi_formulir.php");
    exit();
}
if (!$upload_akta['status']) {
    $_SESSION['pesan-gagal'] = "Akta Kelahiran: " . $upload_akta['error'];
    header("Location: isi_formulir.php");
    exit();
}
if (!$upload_ijazah['status']) {
    $_SESSION['pesan-gagal'] = "Ijazah/SKL: " . $upload_ijazah['error'];
    header("Location: isi_formulir.php");
    exit();
}
if (!$upload_foto['status']) {
    $_SESSION['pesan-gagal'] = "Pas Foto: " . $upload_foto['error'];
    header("Location: isi_formulir.php");
    exit();
}

$file_kk_name     = mysqli_real_escape_string($koneksi, $upload_kk['filename'] ?? '');
$file_akta_name   = mysqli_real_escape_string($koneksi, $upload_akta['filename'] ?? '');
$file_ijazah_name = mysqli_real_escape_string($koneksi, $upload_ijazah['filename'] ?? '');
$file_foto_name   = mysqli_real_escape_string($koneksi, $upload_foto['filename'] ?? '');

if ($is_new) {
    // Generate Nomor Pendaftaran unik: PSB-TAHUN-URUTAN (misal: PSB-2026-0001)
    $tahun = date('Y');
    $q_max = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran");
    $row_max = mysqli_fetch_assoc($q_max);
    $next_number = ($row_max['total'] ?? 0) + 1;

    do {
        $no_pendaftaran = sprintf("PSB-%s-%04d", $tahun, $next_number);
        $cek_no = mysqli_query($koneksi, "SELECT id FROM pendaftaran WHERE no_pendaftaran = '$no_pendaftaran'");
        if (mysqli_num_rows($cek_no) > 0) {
            $next_number++;
        } else {
            break;
        }
    } while (true);

    $insert_sql = "INSERT INTO pendaftaran (
        user_id, no_pendaftaran, nisn, nik, tempat_lahir, tanggal_lahir, 
        jenis_kelamin, alamat, nama_ayah, nama_ibu, no_hp_ortu, 
        file_kk, file_akta, file_ijazah, file_foto, 
        status_berkas, status_kelulusan
    ) VALUES (
        '$user_id', '$no_pendaftaran', '$nisn', '$nik', '$tempat_lahir', '$tanggal_lahir', 
        '$jenis_kelamin', '$alamat', '$nama_ayah', '$nama_ibu', '$no_hp_ortu', 
        '$file_kk_name', '$file_akta_name', '$file_ijazah_name', '$file_foto_name', 
        'pending', 'pending'
    )";

    if (mysqli_query($koneksi, $insert_sql)) {
        $_SESSION['pesan-sukses'] = "Pendaftaran berhasil dikirim! Nomor pendaftaran Anda adalah <strong>$no_pendaftaran</strong>. Berkas Anda akan segera diperiksa oleh panitia.";
        header("Location: dashboard.php");
        exit();
    } else {
        $_SESSION['pesan-gagal'] = "Gagal menyimpan formulir: " . mysqli_error($koneksi);
        header("Location: isi_formulir.php");
        exit();
    }
} else {
    // Update data pendaftaran
    // Jika status berkas sebelumnya 'revisi', kembalikan ke 'pending' untuk diverifikasi ulang
    $status_berkas_baru = ($pendaftaran['status_berkas'] === 'revisi') ? 'pending' : $pendaftaran['status_berkas'];

    $update_sql = "UPDATE pendaftaran SET 
        nisn = '$nisn',
        nik = '$nik',
        tempat_lahir = '$tempat_lahir',
        tanggal_lahir = '$tanggal_lahir',
        jenis_kelamin = '$jenis_kelamin',
        alamat = '$alamat',
        nama_ayah = '$nama_ayah',
        nama_ibu = '$nama_ibu',
        no_hp_ortu = '$no_hp_ortu',
        file_kk = '$file_kk_name',
        file_akta = '$file_akta_name',
        file_ijazah = '$file_ijazah_name',
        file_foto = '$file_foto_name',
        status_berkas = '$status_berkas_baru'
    WHERE user_id = '$user_id'";

    if (mysqli_query($koneksi, $update_sql)) {
        $_SESSION['pesan-sukses'] = "Data formulir dan berkas berhasil diperbarui!";
        header("Location: dashboard.php");
        exit();
    } else {
        $_SESSION['pesan-gagal'] = "Gagal memperbarui formulir: " . mysqli_error($koneksi);
        header("Location: isi_formulir.php");
        exit();
    }
}
