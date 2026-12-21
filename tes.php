<?php
session_start();
require 'config.php';
global $koneksi;

// Pastikan user sudah login dan role-nya adalah siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    $_SESSION['pesan-gagal'] = "Silakan login terlebih dahulu sebagai siswa untuk mengikuti tes!";
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$nama_user = $_SESSION['nama_lengkap'] ?? 'Siswa';

// Ambil data user & pendaftaran
$query = "SELECT u.nama_lengkap, u.email, p.* 
          FROM users u 
          LEFT JOIN pendaftaran p ON u.id = p.user_id 
          WHERE u.id = '$user_id' LIMIT 1";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

if (!$data || empty($data['no_pendaftaran'])) {
    $_SESSION['pesan-gagal'] = "Silakan lengkapi formulir pendaftaran terlebih dahulu sebelum mengikuti tes seleksi!";
    header("Location: siswa/dashboard.php");
    exit();
}

$status_tes = $data['status_tes'] ?? 'belum';
$sudah_dinilai = ($status_tes === 'dinilai' || (int)($data['nilai_tes'] ?? 0) > 0);
$sudah_tes = ($status_tes === 'sudah' || $sudah_dinilai);

// Hitung estimasi umur dari tanggal lahir jika tersedia
$umur_default = '';
if (!empty($data['tanggal_lahir'])) {
    try {
        $tgl_lahir = new DateTime($data['tanggal_lahir']);
        $hari_ini = new DateTime();
        $umur_default = $hari_ini->diff($tgl_lahir)->y;
    } catch (Exception $e) {
        $umur_default = '';
    }
}

$error_msg = '';

// Proses simpan jawaban tes saat form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($sudah_tes) {
        $_SESSION['pesan-gagal'] = "Anda sudah mengirimkan jawaban tes seleksi sebelumnya.";
        header("Location: siswa/dashboard.php");
        exit();
    }

    $jawaban = [
        'nama_anak'     => trim($_POST['nama_anak'] ?? ''),
        'umur'          => trim($_POST['umur'] ?? ''),
        'warna'         => trim($_POST['warna'] ?? ''),
        'matematika'    => trim($_POST['matematika'] ?? ''),
        'huruf'         => trim($_POST['huruf'] ?? ''),
        'sebelum_makan' => trim($_POST['sebelum_makan'] ?? ''),
        'alasan'        => trim($_POST['alasan'] ?? ''),
        'harapan'       => trim($_POST['harapan'] ?? ''),
        'karakter'      => trim($_POST['karakter'] ?? ''),
        'dukungan'      => trim($_POST['dukungan'] ?? ''),
        'kelebihan'     => trim($_POST['kelebihan'] ?? ''),
        'kerja_sama'    => trim($_POST['kerja_sama'] ?? ''),
    ];

    $semua_terisi = true;
    foreach ($jawaban as $nilai) {
        if ($nilai === '') {
            $semua_terisi = false;
            break;
        }
    }

    $umur_int = (int)$jawaban['umur'];
    if (!$semua_terisi) {
        $error_msg = "Semua pertanyaan pada Bagian A dan Bagian B wajib diisi.";
    } elseif ($umur_int < 4 || $umur_int > 18) {
        $error_msg = "Umur calon santri harus di antara 4 hingga 18 tahun.";
    } else {
        $jawaban_json = mysqli_real_escape_string($koneksi, json_encode($jawaban, JSON_UNESCAPED_UNICODE));
        $update_sql = "UPDATE pendaftaran 
                       SET jawaban_tes = '$jawaban_json',
                           status_tes = 'sudah',
                           waktu_tes = NOW()
                       WHERE user_id = '$user_id'";

        if (mysqli_query($koneksi, $update_sql)) {
            $_SESSION['pesan-sukses'] = "Jawaban tes seleksi berhasil dikirim! Hasil tes Anda saat ini sedang diproses oleh guru/panitia.";
            header("Location: siswa/dashboard.php");
            exit();
        } else {
            $error_msg = "Terjadi kesalahan saat menyimpan jawaban tes: " . mysqli_error($koneksi);
        }
    }
}

// Helper untuk mempertahankan nilai form jika terjadi error validasi
$val = function ($key, $fallback = '') {
    return htmlspecialchars($_POST[$key] ?? $fallback, ENT_QUOTES, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tes Seleksi PSB - SDI Plus Nusantara</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .section-title {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 0.65rem;
            margin-bottom: 1.25rem;
        }

        .option-box {
            border: 1px solid #dee2e6;
            border-radius: 0.5rem;
            padding: 0.65rem 1rem;
            transition: border-color 0.15s ease, background-color 0.15s ease;
            cursor: pointer;
        }

        .option-box:hover {
            border-color: #0d6efd;
            background-color: #f8faff;
        }
    </style>
</head>

<body class="bg-body-tertiary">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2" href="siswa/dashboard.php">
                <i class="bi bi-mortarboard-fill fs-4"></i>
                <span>SDI Plus Nusantara</span>
            </a>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-md-block">
                    <div class="fw-bold text-truncate" style="max-width: 200px;"><?= htmlspecialchars($data['nama_lengkap'] ?? $nama_user) ?></div>
                    <small class="text-muted"><span class="badge bg-primary-subtle text-primary">Siswa</span></small>
                </div>
                <a href="logout.php" class="btn btn-outline-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </a>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="siswa/dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Tes Seleksi PSB</li>
            </ol>
        </nav>

        <!-- Info Peserta -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="badge bg-primary-subtle text-primary mb-2">Penerimaan Santri Baru <?= date('Y') ?>/<?= date('Y') + 1 ?></span>
                    <h1 class="h4 fw-bold mb-1">Tes Seleksi Calon Santri & Orang Tua/Wali</h1>
                    <p class="text-muted small mb-0">
                        Peserta: <strong><?= htmlspecialchars($data['nama_lengkap']) ?></strong> &bull;
                        No. Pendaftaran: <span class="font-monospace fw-semibold text-primary"><?= htmlspecialchars($data['no_pendaftaran']) ?></span>
                    </p>
                </div>
                <div>
                    <?php if ($sudah_dinilai): ?>
                        <span class="badge bg-success fs-6 px-3 py-2"><i class="bi bi-check-circle-fill me-1"></i> Sudah Dinilai</span>
                    <?php elseif ($sudah_tes): ?>
                        <span class="badge bg-info text-dark fs-6 px-3 py-2"><i class="bi bi-hourglass-split me-1"></i> Masih Proses</span>
                    <?php else: ?>
                        <span class="badge bg-warning text-dark fs-6 px-3 py-2"><i class="bi bi-pencil-square me-1"></i> Belum Dikerjakan</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if (!empty($error_msg)): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= htmlspecialchars($error_msg) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if ($sudah_tes): ?>
            <!-- Status Jika Tes Sudah Dikerjakan -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5 text-center">
                    <?php if ($sudah_dinilai): ?>
                        <div class="mb-3">
                            <span class="badge bg-success-subtle text-success p-3 rounded-circle">
                                <i class="bi bi-patch-check-fill fs-1"></i>
                            </span>
                        </div>
                        <h2 class="h4 fw-bold mb-2">Tes Seleksi Telah Dinilai</h2>
                        <p class="text-muted mb-3">
                            Guru/Panitia telah memeriksa jawaban tes Anda dan menginput nilai hasil seleksi.
                        </p>
                        <div class="d-inline-block bg-light border rounded-3 px-4 py-3 mb-4">
                            <div class="small text-uppercase text-muted fw-semibold">Nilai Tes Anda</div>
                            <div class="display-6 fw-bold text-primary"><?= (int)$data['nilai_tes'] ?></div>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <span class="badge bg-info-subtle text-info p-3 rounded-circle">
                                <i class="bi bi-hourglass-split fs-1"></i>
                            </span>
                        </div>
                        <h2 class="h4 fw-bold mb-2">Jawaban Tes Sudah Dikirim (Masih Proses)</h2>
                        <p class="text-muted mb-3">
                            Terima kasih, jawaban tes Anda telah tersimpan
                            <?php if (!empty($data['waktu_tes'])): ?>
                                pada <strong><?= date('d M Y, H:i', strtotime($data['waktu_tes'])) ?> WIB</strong>
                                <?php endif; ?>.
                                Saat ini hasil tes sedang dalam proses penilaian oleh guru/panitia PSB.
                        </p>
                    <?php endif; ?>
                    <div>
                        <a href="siswa/dashboard.php" class="btn btn-primary px-4 fw-semibold">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                        </a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- Form Tes Seleksi -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-primary text-white py-3 px-4">
                    <h2 class="h5 fw-bold mb-1">Formulir Tes Penerimaan Santri Baru</h2>
                    <p class="mb-0 small text-white-50">Mohon lengkapi Bagian A bersama calon santri dan Bagian B oleh orang tua/wali dengan jujur.</p>
                </div>

                <div class="card-body p-4 p-md-5">
                    <form action="tes.php" method="POST" onsubmit="return confirm('Pastikan semua jawaban sudah benar. Kirim jawaban tes sekarang?');">

                        <h3 class="h5 text-primary fw-bold section-title">
                            <i class="bi bi-person-hearts me-2"></i>A. Pertanyaan Calon Santri
                        </h3>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label for="nama_anak" class="form-label fw-semibold">1. Siapa nama lengkap kamu? <span class="text-danger">*</span></label>
                                <input type="text" id="nama_anak" name="nama_anak" class="form-control" value="<?= $val('nama_anak', $data['nama_lengkap']) ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label for="umur" class="form-label fw-semibold">2. Berapa umur kamu sekarang? (Tahun) <span class="text-danger">*</span></label>
                                <input type="number" id="umur" name="umur" class="form-control" min="4" max="18" value="<?= $val('umur', (string)$umur_default) ?>" placeholder="Contoh: 7" required>
                            </div>

                            <div class="col-12">
                                <label for="warna" class="form-label fw-semibold">3. Apa warna kesukaan kamu? <span class="text-danger">*</span></label>
                                <input type="text" id="warna" name="warna" class="form-control" value="<?= $val('warna') ?>" placeholder="Contoh: Biru, Hijau, Merah" required>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">4. Berapa hasil dari 2 + 3? <span class="text-danger">*</span></label>
                                <div class="row g-2">
                                    <?php foreach (['4', '5', '6'] as $idx => $opsi): ?>
                                        <div class="col-sm-4">
                                            <label class="option-box d-flex align-items-center gap-2 w-100" for="mat_<?= $idx ?>">
                                                <input class="form-check-input mt-0" type="radio" id="mat_<?= $idx ?>" name="matematika" value="<?= $opsi ?>" <?= (($_POST['matematika'] ?? '') === $opsi) ? 'checked' : '' ?> required>
                                                <span><?= $opsi ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">5. Huruf apakah yang mengawali kata APEL? <span class="text-danger">*</span></label>
                                <div class="row g-2">
                                    <?php foreach (['A', 'B', 'C'] as $idx => $opsi): ?>
                                        <div class="col-sm-4">
                                            <label class="option-box d-flex align-items-center gap-2 w-100" for="huruf_<?= $idx ?>">
                                                <input class="form-check-input mt-0" type="radio" id="huruf_<?= $idx ?>" name="huruf" value="<?= $opsi ?>" <?= (($_POST['huruf'] ?? '') === $opsi) ? 'checked' : '' ?> required>
                                                <span><?= $opsi ?></span>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">6. Apa yang harus dilakukan sebelum makan? <span class="text-danger">*</span></label>
                                <div class="d-flex flex-column gap-2">
                                    <?php foreach (['Mencuci tangan', 'Bermain', 'Tidur'] as $idx => $opsi): ?>
                                        <label class="option-box d-flex align-items-center gap-2" for="makan_<?= $idx ?>">
                                            <input class="form-check-input mt-0" type="radio" id="makan_<?= $idx ?>" name="sebelum_makan" value="<?= $opsi ?>" <?= (($_POST['sebelum_makan'] ?? '') === $opsi) ? 'checked' : '' ?> required>
                                            <span><?= $opsi ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <h3 class="h5 text-primary fw-bold section-title mt-4">
                            <i class="bi bi-people-fill me-2"></i>B. Pertanyaan Orang Tua/Wali
                        </h3>

                        <div class="mb-3">
                            <label for="alasan" class="form-label fw-semibold">1. Mengapa Bapak/Ibu memilih SDI Plus Nusantara? <span class="text-danger">*</span></label>
                            <textarea id="alasan" name="alasan" class="form-control" rows="3" required><?= $val('alasan') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="harapan" class="form-label fw-semibold">2. Apa harapan Bapak/Ibu terhadap pendidikan anak di sekolah ini? <span class="text-danger">*</span></label>
                            <textarea id="harapan" name="harapan" class="form-control" rows="3" required><?= $val('harapan') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="karakter" class="form-label fw-semibold">3. Kemampuan atau karakter apa yang ingin dikembangkan pada anak? <span class="text-danger">*</span></label>
                            <textarea id="karakter" name="karakter" class="form-control" rows="3" required><?= $val('karakter') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="dukungan" class="form-label fw-semibold">4. Bagaimana cara Bapak/Ibu mendukung kegiatan belajar anak di rumah? <span class="text-danger">*</span></label>
                            <textarea id="dukungan" name="dukungan" class="form-control" rows="3" required><?= $val('dukungan') ?></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="kelebihan" class="form-label fw-semibold">5. Apa kelebihan atau potensi yang dimiliki anak? <span class="text-danger">*</span></label>
                            <textarea id="kelebihan" name="kelebihan" class="form-control" rows="3" required><?= $val('kelebihan') ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-semibold">6. Apakah Bapak/Ibu bersedia bekerja sama dengan pihak sekolah dalam mendukung perkembangan anak? <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                <?php foreach (['Bersedia', 'Masih mempertimbangkan'] as $idx => $opsi): ?>
                                    <div class="col-sm-6">
                                        <label class="option-box d-flex align-items-center gap-2 w-100" for="kerjasama_<?= $idx ?>">
                                            <input class="form-check-input mt-0" type="radio" id="kerjasama_<?= $idx ?>" name="kerja_sama" value="<?= $opsi ?>" <?= (($_POST['kerja_sama'] ?? '') === $opsi) ? 'checked' : '' ?> required>
                                            <span><?= $opsi ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="d-flex flex-column flex-sm-row gap-2 justify-content-end pt-2">
                            <a href="siswa/dashboard.php" class="btn btn-light border px-4">Kembali</a>
                            <button type="submit" class="btn btn-primary px-5 fw-semibold">
                                <i class="bi bi-send-check me-1"></i> Kirim Jawaban Tes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer class="container py-4 text-center text-body-secondary border-top mt-5">
        <small>&copy; <?= date('Y') ?> SDI Plus Nusantara PSB Online. Hak Cipta Dilindungi.</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>