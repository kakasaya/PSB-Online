<?php
session_start();
require '../config.php';
global $koneksi;

// Cek apakah user sudah login dan role-nya adalah siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    $_SESSION['pesan-gagal'] = "Silakan login terlebih dahulu sebagai siswa!";
    header("Location: ../login.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$nama_user = $_SESSION['nama_lengkap'] ?? '';

// Ambil data user & pendaftaran
$query = "SELECT u.nama_lengkap, u.email, p.* 
          FROM users u 
          LEFT JOIN pendaftaran p ON u.id = p.user_id 
          WHERE u.id = '$user_id' LIMIT 1";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

$is_registered = !empty($data['no_pendaftaran']);
$is_locked = ($is_registered && $data['status_berkas'] === 'diterima');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_registered ? 'Edit Formulir Pendaftaran' : 'Isi Formulir Pendaftaran' ?> - SDI Plus Nusantara</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .required-asterisk {
            color: #dc3545;
        }

        .file-preview-card {
            background-color: #f8f9fa;
            border: 1px dashed #ced4da;
            border-radius: 8px;
            padding: 12px;
        }

        .section-header {
            border-bottom: 2px solid #e9ecef;
            padding-bottom: 8px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body class="bg-body-tertiary">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2" href="dashboard.php">
                <i class="bi bi-mortarboard-fill fs-4"></i>
                <span>SDI Plus Nusantara</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNavigasi" aria-controls="menuNavigasi" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="d-flex align-items-center gap-3">
                <div class="text-end d-none d-md-block">
                    <div class="fw-bold text-truncate" style="max-width: 200px;"><?= htmlspecialchars($data['nama_lengkap'] ?? $nama_user) ?></div>
                    <small class="text-muted"><span class="badge bg-primary-subtle text-primary">Siswa</span></small>
                </div>
                <a href="../logout.php" class="btn btn-outline-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </a>
            </div>

        </div>
    </nav>

    <!-- Main Content -->
    <main class="container py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page"><?= $is_registered ? 'Edit Formulir' : 'Isi Formulir' ?></li>
            </ol>
        </nav>

        <!-- Flash Message -->
        <?php if (isset($_SESSION['pesan-gagal'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= $_SESSION['pesan-gagal']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['pesan-gagal']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['pesan-sukses'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $_SESSION['pesan-sukses']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['pesan-sukses']); ?>
        <?php endif; ?>

        <!-- Notification for locked status or revision -->
        <?php if ($is_locked): ?>
            <div class="alert alert-success d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-patch-check-fill fs-3 me-3"></i>
                <div>
                    <h5 class="alert-heading mb-1">Berkas Telah Diverifikasi & Diterima!</h5>
                    <p class="mb-0">Data pendaftaran dan berkas Anda sudah disetujui oleh panitia PSB. Formulir dikunci untuk mencegah perubahan data tanpa konfirmasi panitia sekolah.</p>
                </div>
            </div>
        <?php elseif ($is_registered && $data['status_berkas'] === 'revisi'): ?>
            <div class="alert alert-warning border-warning d-flex align-items-start mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-3 text-warning me-3"></i>
                <div>
                    <h5 class="alert-heading text-warning-emphasis mb-1">Perhatian: Berkas Memerlukan Revisi</h5>
                    <p class="mb-1">Panitia telah memeriksa formulir Anda dan meminta perbaikan dengan catatan:</p>
                    <div class="p-2 bg-white rounded border border-warning-subtle fw-semibold text-danger">
                        <i class="bi bi-chat-left-dots me-1"></i> "<?= htmlspecialchars($data['catatan_revisi'] ?: 'Mohon perbaiki data atau berkas yang belum sesuai.') ?>"
                    </div>
                    <small class="text-body-secondary mt-1 d-block">Silakan perbaiki data di bawah ini dan unggah ulang berkas yang diperlukan. Setelah disimpan, status akan dikirim kembali ke panitia untuk diverifikasi ulang.</small>
                </div>
            </div>
        <?php endif; ?>

        <!-- Header Card -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <span class="badge text-bg-primary-subtle text-primary mb-2">Penerimaan Siswa Baru 2026/2027</span>
                        <h1 class="h3 fw-bold mb-1"><?= $is_registered ? 'Formulir Pendaftaran Siswa' : 'Isi Formulir Pendaftaran Siswa' ?></h1>
                        <p class="text-muted mb-0">Lengkapi seluruh informasi data diri, orang tua, serta unggah dokumen persyaratan dengan benar.</p>
                    </div>
                    <?php if ($is_registered): ?>
                        <div class="text-end">
                            <span class="text-muted small d-block">Nomor Pendaftaran</span>
                            <span class="badge bg-primary fs-6 font-monospace"><?= htmlspecialchars($data['no_pendaftaran']) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Form Pendaftaran -->
        <form action="proses_isi_formulir.php" method="POST" enctype="multipart/form-data" id="formPendaftaran">

            <!-- SECTION 1: DATA CALON SISWA -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-primary section-header d-flex align-items-center gap-2">
                        <i class="bi bi-person-bounding-box"></i>
                        <span>1. Data Pribadi Calon Siswa</span>
                    </h2>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nama_lengkap" class="form-label fw-semibold">Nama Lengkap <span class="required-asterisk">*</span></label>
                            <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap"
                                value="<?= htmlspecialchars($data['nama_lengkap'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                            <div class="form-text">Nama lengkap sesuai Akta Kelahiran atau Ijazah sebelumnya.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email Terdaftar</label>
                            <input type="email" class="form-control bg-light" id="email"
                                value="<?= htmlspecialchars($data['email'] ?? '') ?>" readonly disabled>
                            <div class="form-text">Digunakan untuk akun masuk PSB Online.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="nisn" class="form-label fw-semibold">NISN (Nomor Induk Siswa Nasional) <span class="required-asterisk">*</span></label>
                            <input type="text" class="form-control" id="nisn" name="nisn"
                                maxlength="10" pattern="[0-9]{10}" inputmode="numeric"
                                placeholder="Contoh: 0123456789 (10 digit)"
                                value="<?= htmlspecialchars($data['nisn'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                            <div class="form-text">10 digit angka NISN dari sekolah asal/TK.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="nik" class="form-label fw-semibold">NIK (Nomor Induk Kependudukan) <span class="required-asterisk">*</span></label>
                            <input type="text" class="form-control" id="nik" name="nik"
                                maxlength="16" pattern="[0-9]{16}" inputmode="numeric"
                                placeholder="Contoh: 3201xxxxxxxxxxxx (16 digit)"
                                value="<?= htmlspecialchars($data['nik'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                            <div class="form-text">16 digit NIK calon santri yang tercantum pada Kartu Keluarga (KK).</div>
                        </div>

                        <div class="col-md-6">
                            <label for="tempat_lahir" class="form-label fw-semibold">Tempat Lahir <span class="required-asterisk">*</span></label>
                            <input type="text" class="form-control" id="tempat_lahir" name="tempat_lahir"
                                placeholder="Contoh: Jakarta"
                                value="<?= htmlspecialchars($data['tempat_lahir'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                        </div>

                        <div class="col-md-6">
                            <label for="tanggal_lahir" class="form-label fw-semibold">Tanggal Lahir <span class="required-asterisk">*</span></label>
                            <input type="date" class="form-control" id="tanggal_lahir" name="tanggal_lahir"
                                value="<?= htmlspecialchars($data['tanggal_lahir'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-semibold d-block">Jenis Kelamin <span class="required-asterisk">*</span></label>
                            <div class="d-flex gap-4 mt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_l" value="L"
                                        <?= (($data['jenis_kelamin'] ?? '') === 'L') ? 'checked' : '' ?> required <?= $is_locked ? 'disabled' : '' ?>>
                                    <label class="form-check-label" for="jk_l">
                                        <i class="bi bi-gender-male text-primary"></i> Laki-laki
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="jenis_kelamin" id="jk_p" value="P"
                                        <?= (($data['jenis_kelamin'] ?? '') === 'P') ? 'checked' : '' ?> required <?= $is_locked ? 'disabled' : '' ?>>
                                    <label class="form-check-label" for="jk_p">
                                        <i class="bi bi-gender-female text-danger"></i> Perempuan
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label for="alamat" class="form-label fw-semibold">Alamat Lengkap Tempat Tinggal <span class="required-asterisk">*</span></label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="3"
                                placeholder="Nama jalan, RT/RW, Kelurahan, Kecamatan, Kota/Kabupaten, Kode Pos"
                                required <?= $is_locked ? 'disabled' : '' ?>><?= htmlspecialchars($data['alamat'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 2: DATA ORANG TUA / WALI -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-primary section-header d-flex align-items-center gap-2">
                        <i class="bi bi-people-fill"></i>
                        <span>2. Data Orang Tua / Wali</span>
                    </h2>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nama_ayah" class="form-label fw-semibold">Nama Lengkap Ayah Kandung <span class="required-asterisk">*</span></label>
                            <input type="text" class="form-control" id="nama_ayah" name="nama_ayah"
                                placeholder="Masukkan nama lengkap ayah"
                                value="<?= htmlspecialchars($data['nama_ayah'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                        </div>

                        <div class="col-md-6">
                            <label for="nama_ibu" class="form-label fw-semibold">Nama Lengkap Ibu Kandung <span class="required-asterisk">*</span></label>
                            <input type="text" class="form-control" id="nama_ibu" name="nama_ibu"
                                placeholder="Masukkan nama lengkap ibu"
                                value="<?= htmlspecialchars($data['nama_ibu'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                        </div>

                        <div class="col-md-6">
                            <label for="no_hp_ortu" class="form-label fw-semibold">Nomor HP / WhatsApp Orang Tua / Wali <span class="required-asterisk">*</span></label>
                            <input type="tel" class="form-control" id="no_hp_ortu" name="no_hp_ortu"
                                placeholder="Contoh: 081234567890" maxlength="15"
                                value="<?= htmlspecialchars($data['no_hp_ortu'] ?? '') ?>"
                                required <?= $is_locked ? 'disabled' : '' ?>>
                            <div class="form-text">Pastikan nomor aktif untuk menerima informasi PSB melalui pesan/WhatsApp.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 3: UPLOAD BERKAS PERSYARATAN -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold text-primary section-header d-flex align-items-center gap-2">
                        <i class="bi bi-folder-check"></i>
                        <span>3. Berkas Persyaratan</span>
                    </h2>
                    <div class="alert alert-info py-2 px-3 small d-flex align-items-center mb-3">
                        <i class="bi bi-info-circle-fill fs-5 me-2"></i>
                        <div>
                            Format dokumen yang didukung: <strong>PDF, JPG, JPEG, PNG</strong>. Maksimal ukuran file masing-masing adalah <strong>2 MB</strong>.
                            <?= $is_registered ? 'Jika tidak ingin mengubah file yang sudah ada, biarkan kolom upload kosong.' : '' ?>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- 1. File Kartu Keluarga (KK) -->
                        <div class="col-md-6">
                            <label for="file_kk" class="form-label fw-semibold">
                                Scan / Foto Kartu Keluarga (KK) <?= empty($data['file_kk']) ? '<span class="required-asterisk">*</span>' : '' ?>
                            </label>
                            <input type="file" class="form-control" id="file_kk" name="file_kk"
                                accept=".pdf,.jpg,.jpeg,.png"
                                <?= empty($data['file_kk']) ? 'required' : '' ?> <?= $is_locked ? 'disabled' : '' ?>>
                            <?php if (!empty($data['file_kk'])): ?>
                                <div class="file-preview-card mt-2 d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2 text-truncate">
                                        <i class="bi bi-file-earmark-check-fill text-success fs-5"></i>
                                        <span class="small text-truncate">Berkas KK tersimpan</span>
                                    </div>
                                    <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=kk" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 text-nowrap">
                                        <i class="bi bi-eye me-1"></i> Lihat
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Pastikan seluruh data anggota keluarga terbaca jelas.</div>
                        </div>

                        <!-- 2. File KTP Orang Tua / Wali -->
                        <div class="col-md-6">
                            <label for="file_ktp" class="form-label fw-semibold">
                                Scan / Foto KTP Orang Tua / Wali <?= empty($data['file_ktp']) ? '<span class="required-asterisk">*</span>' : '' ?>
                            </label>
                            <input type="file" class="form-control" id="file_ktp" name="file_ktp"
                                accept=".pdf,.jpg,.jpeg,.png"
                                <?= empty($data['file_ktp']) ? 'required' : '' ?> <?= $is_locked ? 'disabled' : '' ?>>
                            <?php if (!empty($data['file_ktp'])): ?>
                                <div class="file-preview-card mt-2 d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2 text-truncate">
                                        <i class="bi bi-file-earmark-check-fill text-success fs-5"></i>
                                        <span class="small text-truncate">Berkas KTP tersimpan</span>
                                    </div>
                                    <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=ktp" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 text-nowrap">
                                        <i class="bi bi-eye me-1"></i> Lihat
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Foto atau scan KTP Ayah/Ibu/Wali yang masih berlaku.</div>
                        </div>

                        <!-- 3. File Akta Kelahiran -->
                        <div class="col-md-6">
                            <label for="file_akta" class="form-label fw-semibold">
                                Scan / Foto Akta Kelahiran <?= empty($data['file_akta']) ? '<span class="required-asterisk">*</span>' : '' ?>
                            </label>
                            <input type="file" class="form-control" id="file_akta" name="file_akta"
                                accept=".pdf,.jpg,.jpeg,.png"
                                <?= empty($data['file_akta']) ? 'required' : '' ?> <?= $is_locked ? 'disabled' : '' ?>>
                            <?php if (!empty($data['file_akta'])): ?>
                                <div class="file-preview-card mt-2 d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2 text-truncate">
                                        <i class="bi bi-file-earmark-check-fill text-success fs-5"></i>
                                        <span class="small text-truncate">Berkas Akta tersimpan</span>
                                    </div>
                                    <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=akta" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 text-nowrap">
                                        <i class="bi bi-eye me-1"></i> Lihat
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Scan Akta Kelahiran asli dari Disdukcapil.</div>
                        </div>

                        <!-- 4. File Ijazah / SKL -->
                        <div class="col-md-6">
                            <label for="file_ijazah" class="form-label fw-semibold">
                                Scan Ijazah / Surat Keterangan Lulus (SKL) <?= empty($data['file_ijazah']) ? '<span class="required-asterisk">*</span>' : '' ?>
                            </label>
                            <input type="file" class="form-control" id="file_ijazah" name="file_ijazah"
                                accept=".pdf,.jpg,.jpeg,.png"
                                <?= empty($data['file_ijazah']) ? 'required' : '' ?> <?= $is_locked ? 'disabled' : '' ?>>
                            <?php if (!empty($data['file_ijazah'])): ?>
                                <div class="file-preview-card mt-2 d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2 text-truncate">
                                        <i class="bi bi-file-earmark-check-fill text-success fs-5"></i>
                                        <span class="small text-truncate">Berkas Ijazah/SKL tersimpan</span>
                                    </div>
                                    <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=ijazah" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 text-nowrap">
                                        <i class="bi bi-eye me-1"></i> Lihat
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Ijazah TK/RA atau Surat Keterangan Lulus dari sekolah sebelumnya.</div>
                        </div>

                        <!-- 5. Foto Profil / Pas Foto 3x4 -->
                        <div class="col-md-6">
                            <label for="file_foto" class="form-label fw-semibold">
                                Foto Profil / Pas Foto (3x4) <?= empty($data['file_foto']) ? '<span class="required-asterisk">*</span>' : '' ?>
                            </label>
                            <input type="file" class="form-control" id="file_foto" name="file_foto"
                                accept=".jpg,.jpeg,.png"
                                <?= empty($data['file_foto']) ? 'required' : '' ?> <?= $is_locked ? 'disabled' : '' ?>>
                            <div id="preview_foto_baru" class="mt-2 d-none">
                                <img id="img_foto_baru" src="#" alt="Pratinjau Foto" class="rounded border" style="width: 60px; height: 78px; object-fit: cover;">
                                <small class="text-primary ms-2">Pratinjau foto baru</small>
                            </div>
                            <?php if (!empty($data['file_foto'])): ?>
                                <div class="file-preview-card mt-2 d-flex align-items-center gap-3">
                                    <img src="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" alt="Pas Foto" class="rounded border" style="width: 50px; height: 65px; object-fit: cover;">
                                    <div class="flex-grow-1 text-truncate">
                                        <div class="small fw-semibold">Foto Profil</div>
                                        <span class="badge bg-success-subtle text-success small">Foto Tersimpan</span>
                                    </div>
                                    <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2 text-nowrap">
                                        <i class="bi bi-eye me-1"></i> Lihat
                                    </a>
                                </div>
                            <?php endif; ?>
                            <div class="form-text">Pas foto berwarna dengan latar belakang merah atau biru (JPG/PNG).</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SECTION 4: PERNYATAAN & SUBMIT -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="pernyataan" required <?= $is_locked ? 'disabled checked' : '' ?>>
                        <label class="form-check-label text-body-secondary small" for="pernyataan">
                            Saya menyatakan dengan sesungguhnya bahwa seluruh data dan berkas yang saya isikan pada formulir pendaftaran ini adalah benar, sah, dan dapat dipertanggungjawabkan sesuai ketentuan PSB Online SDI Plus Nusantara.
                        </label>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                        </a>
                        <?php if (!$is_locked): ?>
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="bi bi-send-check me-1"></i> <?= $is_registered ? 'Simpan Perubahan Formulir' : 'Kirim Formulir Pendaftaran' ?>
                            </button>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary py-2 px-3">
                                <i class="bi bi-lock-fill me-1"></i> Formulir Telah Terkunci
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </form>
    </main>

    <footer class="container py-4 text-center text-body-secondary border-top mt-5">
        <small>&copy; <?= date('Y') ?> SDI Plus Nusantara PSB Online. Hak Cipta Dilindungi.</small>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validasi ukuran file pada sisi client (Maks 2MB) + pratinjau pas foto
        const fileInputs = document.querySelectorAll('input[type="file"]');
        fileInputs.forEach(input => {
            input.addEventListener('change', function() {
                if (this.files && this.files[0]) {
                    const fileSize = this.files[0].size / 1024 / 1024; // MB
                    if (fileSize > 2) {
                        alert('Ukuran file ' + this.files[0].name + ' melebihi batas maksimal 2MB (' + fileSize.toFixed(2) + ' MB). Silakan pilih file yang lebih kecil.');
                        this.value = '';
                        return;
                    }
                    if (this.id === 'file_foto') {
                        const previewBox = document.getElementById('preview_foto_baru');
                        const previewImg = document.getElementById('img_foto_baru');
                        previewImg.src = URL.createObjectURL(this.files[0]);
                        previewBox.classList.remove('d-none');
                    }
                }
            });
        });
    </script>
</body>

</html>