
<?php
session_start();
require '../config.php';
global $koneksi;

// 1. Cek apakah user sudah login sebagai siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    $_SESSION['pesan-gagal'] = "Silakan login terlebih dahulu sebagai siswa!";
    header("Location: ../login.php");
    exit();
}

// 2. Pastikan halaman diakses menggunakan method POST dari form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard.php");
    exit();
}

// 3. Cek ukuran total file yang dikirim
if (
    empty($_POST) &&
    empty($_FILES) &&
    isset($_SERVER['CONTENT_LENGTH']) &&
    (int) $_SERVER['CONTENT_LENGTH'] > 0
) {
    $batas_post = ini_get('post_max_size');

    $_SESSION['pesan-gagal'] =
        "Total ukuran berkas yang dikirim terlalu besar (melebihi batas server: $batas_post). Silakan kompres ukuran file lalu coba lagi.";

    header("Location: isi_formulir.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 4. Cek apakah siswa sudah pernah mengisi formulir
$query_cek = "SELECT * FROM pendaftaran WHERE user_id = '$user_id' LIMIT 1";
$result_cek = mysqli_query($koneksi, $query_cek);
$pendaftaran = mysqli_fetch_assoc($result_cek);

// Jika berkas sudah diterima, data tidak boleh diubah
if ($pendaftaran && $pendaftaran['status_berkas'] === 'diterima') {
    $_SESSION['pesan-gagal'] =
        "Data pendaftaran Anda sudah diverifikasi dan berstatus Diterima. Data tidak dapat diubah lagi.";

    header("Location: dashboard.php");
    exit();
}

// 5. Ambil data teks dari formulir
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

// Update nama lengkap di tabel users jika diisi
if (!empty($nama_lengkap)) {
    mysqli_query(
        $koneksi,
        "UPDATE users SET nama_lengkap = '$nama_lengkap' WHERE id = '$user_id'"
    );

    $_SESSION['nama_lengkap'] = $nama_lengkap;
}

// Validasi input teks wajib diisi
if (
    empty($nisn) ||
    empty($nik) ||
    empty($tempat_lahir) ||
    empty($tanggal_lahir) ||
    empty($jenis_kelamin) ||
    empty($alamat) ||
    empty($nama_ayah) ||
    empty($nama_ibu) ||
    empty($no_hp_ortu)
) {
    $_SESSION['pesan-gagal'] = "Semua kolom formulir wajib diisi dengan lengkap!";

    header("Location: isi_formulir.php");
    exit();
}

// 6. Tentukan lokasi folder utama upload
$folder_uploads = __DIR__ . '/../uploads/';

/**
 * Fungsi upload berkas:
 * 1. Cek apakah user mengupload file baru.
 * 2. Cek error upload.
 * 3. Ambil informasi file.
 * 4. Cek ekstensi file.
 * 5. Cek ukuran file maksimal 2 MB.
 * 6. Siapkan folder tujuan.
 * 7. Buat nama file baru.
 * 8. Pindahkan file ke folder uploads.
 */

function upload_berkas(
    $nama_input,
    $nama_folder,
    $user_id,
    $ekstensi_boleh,
    $file_lama
) {
    global $folder_uploads;

    // Langkah 1: Cek apakah ada file yang dipilih
    if (
        !isset($_FILES[$nama_input]) ||
        $_FILES[$nama_input]['error'] === UPLOAD_ERR_NO_FILE
    ) {
        // Jika belum pernah upload, file wajib diunggah
        if (empty($file_lama)) {
            return [
                'berhasil' => false,
                'pesan' => "Berkas wajib diunggah."
            ];
        }

        // Jika edit tanpa upload baru, gunakan file lama
        return [
            'berhasil' => true,
            'nama_file' => $file_lama,
            'file_baru' => false
        ];
    }

    // Langkah 2: Cek error upload
    $error_code = $_FILES[$nama_input]['error'];

    if ($error_code !== UPLOAD_ERR_OK) {

        if (
            $error_code === UPLOAD_ERR_INI_SIZE ||
            $error_code === UPLOAD_ERR_FORM_SIZE
        ) {
            return [
                'berhasil' => false,
                'pesan' => "Ukuran file melebihi batas maksimal server (" .
                    ini_get('upload_max_filesize') . ")."
            ];
        }

        if (
            $error_code === UPLOAD_ERR_NO_TMP_DIR ||
            $error_code === UPLOAD_ERR_CANT_WRITE
        ) {
            return [
                'berhasil' => false,
                'pesan' => "Server gagal menyimpan file sementara (Kode error: $error_code). Pastikan upload_tmp_dir mengarah ke folder yang tersedia."
            ];
        }

        return [
            'berhasil' => false,
            'pesan' => "Terjadi kesalahan saat mengupload file (Kode error: $error_code)."
        ];
    }

    // Langkah 3: Ambil informasi file
    $nama_asli   = $_FILES[$nama_input]['name'];
    $ukuran_file = $_FILES[$nama_input]['size'];
    $tmp_file    = $_FILES[$nama_input]['tmp_name'];

    // Langkah 4: Cek ekstensi file
    $ekstensi = strtolower(
        pathinfo($nama_asli, PATHINFO_EXTENSION)
    );

    if (!in_array($ekstensi, $ekstensi_boleh)) {
        $daftar_format = strtoupper(
            implode(', ', $ekstensi_boleh)
        );

        return [
            'berhasil' => false,
            'pesan' => "Format file tidak didukung. Gunakan format: $daftar_format."
        ];
    }

    // Langkah 5: Cek ukuran maksimal 2 MB
    $maksimal_ukuran = 2 * 1024 * 1024;

    if (
        $ukuran_file > $maksimal_ukuran ||
        $ukuran_file <= 0
    ) {
        return [
            'berhasil' => false,
            'pesan' => "Ukuran file tidak valid atau melebihi batas maksimal 2 MB."
        ];
    }

    // Langkah 6: Siapkan folder tujuan
    $folder_tujuan = $folder_uploads . $nama_folder . '/';

    if (!is_dir($folder_tujuan)) {
        mkdir($folder_tujuan, 0777, true);
    }

    // Langkah 7: Buat nama file baru
    $nama_file_baru =
        $nama_folder . '_' .
        $user_id . '_' .
        time() . '_' .
        rand(100, 999) . '.' .
        $ekstensi;

    $path_relatif = $nama_folder . '/' . $nama_file_baru;
    $path_tujuan = $folder_uploads . $path_relatif;

    // Langkah 8: Pindahkan file
    if (move_uploaded_file($tmp_file, $path_tujuan)) {
        return [
            'berhasil' => true,
            'nama_file' => $path_relatif,
            'file_baru' => true
        ];
    }

    return [
        'berhasil' => false,
        'pesan' => "Gagal memindahkan file ke folder uploads. Pastikan folder memiliki izin tulis."
    ];
}

// 7. Ambil nama file lama jika sedang edit
$is_new = empty($pendaftaran);

$lama_kk     = $pendaftaran['file_kk'] ?? '';
$lama_ktp    = $pendaftaran['file_ktp'] ?? '';
$lama_akta   = $pendaftaran['file_akta'] ?? '';
$lama_ijazah = $pendaftaran['file_ijazah'] ?? '';
$lama_foto   = $pendaftaran['file_foto'] ?? '';

// 8. Proses upload masing-masing berkas
$hasil_kk = upload_berkas(
    'file_kk',
    'kk',
    $user_id,
    ['pdf', 'jpg', 'jpeg', 'png'],
    $lama_kk
);

$hasil_ktp = upload_berkas(
    'file_ktp',
    'ktp',
    $user_id,
    ['pdf', 'jpg', 'jpeg', 'png'],
    $lama_ktp
);

$hasil_akta = upload_berkas(
    'file_akta',
    'akta',
    $user_id,
    ['pdf', 'jpg', 'jpeg', 'png'],
    $lama_akta
);

$hasil_ijazah = upload_berkas(
    'file_ijazah',
    'ijazah',
    $user_id,
    ['pdf', 'jpg', 'jpeg', 'png'],
    $lama_ijazah
);

$hasil_foto = upload_berkas(
    'file_foto',
    'foto',
    $user_id,
    ['jpg', 'jpeg', 'png'],
    $lama_foto
);

// 9. Cek apakah ada upload yang gagal
$daftar_upload = [
    'Kartu Keluarga' => $hasil_kk,
    'KTP Orang Tua'  => $hasil_ktp,
    'Akta Kelahiran' => $hasil_akta,
    'Ijazah/SKL'     => $hasil_ijazah,
    'Pas Foto'       => $hasil_foto
];

// Fungsi untuk menghapus file baru jika terjadi kegagalan
function hapus_file_baru($daftar_upload, $folder_uploads)
{
    foreach ($daftar_upload as $item) {
        if (
            !empty($item['file_baru']) &&
            !empty($item['nama_file']) &&
            file_exists($folder_uploads . $item['nama_file'])
        ) {
            @unlink($folder_uploads . $item['nama_file']);
        }
    }
}

foreach ($daftar_upload as $label_berkas => $hasil) {

    if (!$hasil['berhasil']) {

        hapus_file_baru($daftar_upload, $folder_uploads);

        $_SESSION['pesan-gagal'] =
            $label_berkas . ": " . $hasil['pesan'];

        header("Location: isi_formulir.php");
        exit();
    }
}

// Bersihkan nama file untuk query database
$file_kk_name = mysqli_real_escape_string(
    $koneksi,
    $hasil_kk['nama_file']
);

$file_ktp_name = mysqli_real_escape_string(
    $koneksi,
    $hasil_ktp['nama_file']
);

$file_akta_name = mysqli_real_escape_string(
    $koneksi,
    $hasil_akta['nama_file']
);

$file_ijazah_name = mysqli_real_escape_string(
    $koneksi,
    $hasil_ijazah['nama_file']
);

$file_foto_name = mysqli_real_escape_string(
    $koneksi,
    $hasil_foto['nama_file']
);

// 10. Simpan data ke database
// INSERT jika baru, UPDATE jika sudah pernah daftar

if ($is_new) {

    // Generate Nomor Pendaftaran unik: PSB-TAHUN-URUTAN
    $tahun = date('Y');

    $q_max = mysqli_query(
        $koneksi,
        "SELECT COUNT(*) as total FROM pendaftaran"
    );

    $row_max = mysqli_fetch_assoc($q_max);
    $next_number = ($row_max['total'] ?? 0) + 1;

    do {

        $no_pendaftaran = sprintf(
            "PSB-%s-%04d",
            $tahun,
            $next_number
        );

        $cek_no = mysqli_query(
            $koneksi,
            "SELECT id FROM pendaftaran WHERE no_pendaftaran = '$no_pendaftaran'"
        );

        if (mysqli_num_rows($cek_no) > 0) {
            $next_number++;
        } else {
            break;
        }

    } while (true);

    // INSERT data pendaftaran baru
    $insert_sql = "INSERT INTO pendaftaran (
        user_id,
        no_pendaftaran,
        nisn,
        nik,
        tempat_lahir,
        tanggal_lahir,
        jenis_kelamin,
        alamat,
        nama_ayah,
        nama_ibu,
        no_hp_ortu,
        file_kk,
        file_ktp,
        file_akta,
        file_ijazah,
        file_foto,
        status_berkas,
        status_kelulusan
    ) VALUES (
        '$user_id',
        '$no_pendaftaran',
        '$nisn',
        '$nik',
        '$tempat_lahir',
        '$tanggal_lahir',
        '$jenis_kelamin',
        '$alamat',
        '$nama_ayah',
        '$nama_ibu',
        '$no_hp_ortu',
        '$file_kk_name',
        '$file_ktp_name',
        '$file_akta_name',
        '$file_ijazah_name',
        '$file_foto_name',
        'pending',
        'pending'
    )";

    if (mysqli_query($koneksi, $insert_sql)) {

        $_SESSION['pesan-sukses'] =
            "Pendaftaran berhasil dikirim! Nomor pendaftaran Anda adalah <strong>$no_pendaftaran</strong>. Berkas Anda akan segera diperiksa oleh panitia.";

        header("Location: dashboard.php");
        exit();

    } else {

        hapus_file_baru($daftar_upload, $folder_uploads);

        $_SESSION['pesan-gagal'] =
            "Gagal menyimpan formulir: " . mysqli_error($koneksi);

        header("Location: isi_formulir.php");
        exit();
    }

} else {

    // Update data pendaftaran
    // Jika status sebelumnya revisi, kembalikan menjadi pending
    $status_berkas_baru =
        ($pendaftaran['status_berkas'] === 'revisi')
        ? 'pending'
        : $pendaftaran['status_berkas'];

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
        file_ktp = '$file_ktp_name',
        file_akta = '$file_akta_name',
        file_ijazah = '$file_ijazah_name',
        file_foto = '$file_foto_name',
        status_berkas = '$status_berkas_baru'
    WHERE user_id = '$user_id'";

    if (mysqli_query($koneksi, $update_sql)) {

        // Hapus file lama hanya jika file baru berhasil disimpan
        $pasangan_file = [
            [$hasil_kk, $lama_kk],
            [$hasil_ktp, $lama_ktp],
            [$hasil_akta, $lama_akta],
            [$hasil_ijazah, $lama_ijazah],
            [$hasil_foto, $lama_foto]
        ];

        foreach ($pasangan_file as [$hasil, $file_lama]) {

            if (
                !empty($hasil['file_baru']) &&
                !empty($file_lama) &&
                $file_lama !== $hasil['nama_file'] &&
                file_exists($folder_uploads . $file_lama)
            ) {
                @unlink($folder_uploads . $file_lama);
            }
        }

        $_SESSION['pesan-sukses'] =
            "Data formulir dan berkas berhasil diperbarui!";

        header("Location: dashboard.php");
        exit();

    } else {

        hapus_file_baru($daftar_upload, $folder_uploads);

        $_SESSION['pesan-gagal'] =
            "Gagal memperbarui formulir: " . mysqli_error($koneksi);

        header("Location: isi_formulir.php");
        exit();
    }
}