<?php
session_start();
require '../config.php';
global $koneksi;

// Pastikan user sudah login dan perannya adalah guru atau admin
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] !== 'guru' && $_SESSION['role'] !== 'admin')) {
    $_SESSION['pesan-gagal'] = "Akses ditolak! Anda harus login sebagai Guru / Admin.";
    header("Location: ../login.php");
    exit();
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    $_SESSION['pesan-gagal'] = "ID Pendaftar tidak valid.";
    header("Location: dashboard.php");
    exit();
}

// Ambil data pendaftaran dan user
$query = "SELECT p.*, u.nama_lengkap, u.email, u.created_at AS tgl_buat_akun 
          FROM pendaftaran p 
          JOIN users u ON p.user_id = u.id 
          WHERE p.id = '$id' LIMIT 1";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    $_SESSION['pesan-gagal'] = "Data calon santri tidak ditemukan!";
    header("Location: dashboard.php");
    exit();
}

// Format nomor WhatsApp (ganti 08xx jadi 628xx jika perlu)
$no_wa = preg_replace('/[^0-9]/', '', $data['no_hp_ortu'] ?? '');
if (str_starts_with($no_wa, '0')) {
    $no_wa = '62' . substr($no_wa, 1);
}

// Status dan jawaban tes
$status_tes = $data['status_tes'] ?? 'belum';
$sudah_dinilai = ($status_tes === 'dinilai' || (int)($data['nilai_tes'] ?? 0) > 0);
$sudah_tes = ($status_tes === 'sudah' || $sudah_dinilai);
$jawaban_tes = !empty($data['jawaban_tes']) ? json_decode($data['jawaban_tes'], true) : null;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Berkas - <?= htmlspecialchars($data['nama_lengkap']) ?> - SDI Plus Nusantara</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .data-label {
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
            font-weight: 600;
        }

        .data-value {
            font-size: 0.95rem;
            color: #212529;
            font-weight: 500;
        }

        .doc-preview-card {
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px;
            background: #fff;
            transition: all 0.2s ease;
        }

        .doc-preview-card:hover {
            border-color: #0d6efd;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
        }
    </style>
</head>

<body class="bg-body-tertiary">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="dashboard.php">
                <i class="bi bi-shield-check text-primary fs-4"></i>
                <span>SDI Plus Nusantara <small class="fw-normal text-secondary fs-6">| Panel Panitia PSB</small></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNavigasi" aria-controls="menuNavigasi" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuNavigasi">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="bi bi-speedometer2 me-1"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../cek_kelulusan.php" target="_blank">
                            <i class="bi bi-search me-1"></i> Cek Kelulusan
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php" target="_blank">
                            <i class="bi bi-globe me-1"></i> Beranda Utama
                        </a>
                    </li>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end text-white d-none d-md-block">
                        <div class="fw-semibold small"><?= htmlspecialchars($_SESSION['nama_lengkap'] ?? 'Panitia PSB') ?></div>
                        <span class="badge bg-primary">Guru / Admin</span>
                    </div>
                    <a href="../logout.php" class="btn btn-outline-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin keluar?');">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="container py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Verifikasi: <?= htmlspecialchars($data['nama_lengkap']) ?></li>
            </ol>
        </nav>

        <!-- Flash Messages -->
        <?php if (isset($_SESSION['pesan-sukses'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $_SESSION['pesan-sukses']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['pesan-sukses']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['pesan-gagal'])): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= $_SESSION['pesan-gagal']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['pesan-gagal']); ?>
        <?php endif; ?>

        <!-- Candidate Top Banner -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <?php if (!empty($data['file_foto'])): ?>
                            <img src="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" alt="Pas Foto" class="rounded border shadow-sm" style="width: 65px; height: 85px; object-fit: cover;">
                        <?php else: ?>
                            <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted" style="width: 65px; height: 85px;">
                                <i class="bi bi-person fs-1"></i>
                            </div>
                        <?php endif; ?>
                        <div>
                            <span class="badge bg-primary font-monospace fs-6 mb-1"><?= htmlspecialchars($data['no_pendaftaran']) ?></span>
                            <h1 class="h4 fw-bold mb-1"><?= htmlspecialchars($data['nama_lengkap']) ?></h1>
                            <p class="text-muted small mb-0">
                                <i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($data['email']) ?> &bull;
                                <i class="bi bi-clock-history ms-1 me-1"></i> Terdaftar sejak: <?= date('d M Y, H:i', strtotime($data['updated_at'])) ?>
                            </p>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <!-- Status Berkas Badge -->
                        <?php if ($data['status_berkas'] === 'diterima'): ?>
                            <span class="badge bg-success fs-6 py-2 px-3"><i class="bi bi-check-circle me-1"></i> Berkas Diterima</span>
                        <?php elseif ($data['status_berkas'] === 'revisi'): ?>
                            <span class="badge bg-danger fs-6 py-2 px-3"><i class="bi bi-exclamation-triangle me-1"></i> Perlu Revisi</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark fs-6 py-2 px-3"><i class="bi bi-hourglass-split me-1"></i> Menunggu Verifikasi</span>
                        <?php endif; ?>

                        <!-- Status Tes Badge -->
                        <?php if ($sudah_dinilai): ?>
                            <span class="badge bg-primary-subtle text-primary border border-primary fs-6 py-2 px-3"><i class="bi bi-clipboard2-check-fill me-1"></i> Nilai Tes: <?= (int)$data['nilai_tes'] ?></span>
                        <?php elseif ($sudah_tes): ?>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info fs-6 py-2 px-3"><i class="bi bi-hourglass-split me-1"></i> Tes: Masih Proses</span>
                        <?php else: ?>
                            <span class="badge bg-light text-secondary border fs-6 py-2 px-3"><i class="bi bi-pencil me-1"></i> Belum Tes</span>
                        <?php endif; ?>

                        <!-- Status Kelulusan Badge -->
                        <?php if ($data['status_kelulusan'] === 'lulus'): ?>
                            <span class="badge bg-success-subtle text-success border border-success fs-6 py-2 px-3"><i class="bi bi-trophy-fill me-1"></i> LULUS</span>
                        <?php elseif ($data['status_kelulusan'] === 'tidak_lulus'): ?>
                            <span class="badge bg-danger-subtle text-danger border border-danger fs-6 py-2 px-3"><i class="bi bi-x-circle me-1"></i> TIDAK LULUS</span>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary border fs-6 py-2 px-3"><i class="bi bi-clock me-1"></i> Seleksi Pending</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Kolom Kiri: Biodata Lengkap & Berkas Dokumen (col-lg-7) -->
            <div class="col-lg-7">
                <!-- Biodata Pribadi -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h2 class="h6 fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                            <i class="bi bi-person-vcard-fill"></i>
                            <span>1. Biodata Calon Santri & Orang Tua</span>
                        </h2>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="data-label">NISN</div>
                                <div class="data-value font-monospace"><?= htmlspecialchars($data['nisn'] ?: '-') ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="data-label">NIK</div>
                                <div class="data-value font-monospace"><?= htmlspecialchars($data['nik'] ?: '-') ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="data-label">Tempat, Tanggal Lahir</div>
                                <div class="data-value">
                                    <?= htmlspecialchars($data['tempat_lahir'] ?: '-') ?>,
                                    <?= !empty($data['tanggal_lahir']) ? date('d F Y', strtotime($data['tanggal_lahir'])) : '-' ?>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="data-label">Jenis Kelamin</div>
                                <div class="data-value">
                                    <?= ($data['jenis_kelamin'] === 'L') ? '<i class="bi bi-gender-male text-primary"></i> Laki-laki' : (($data['jenis_kelamin'] === 'P') ? '<i class="bi bi-gender-female text-danger"></i> Perempuan' : '-') ?>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="data-label">Alamat Lengkap</div>
                                <div class="data-value"><?= nl2br(htmlspecialchars($data['alamat'] ?: '-')) ?></div>
                            </div>

                            <div class="col-12">
                                <hr class="my-2">
                            </div>

                            <div class="col-sm-6">
                                <div class="data-label">Nama Lengkap Ayah</div>
                                <div class="data-value"><?= htmlspecialchars($data['nama_ayah'] ?: '-') ?></div>
                            </div>
                            <div class="col-sm-6">
                                <div class="data-label">Nama Lengkap Ibu</div>
                                <div class="data-value"><?= htmlspecialchars($data['nama_ibu'] ?: '-') ?></div>
                            </div>
                            <div class="col-12">
                                <div class="data-label">No. HP / WhatsApp Orang Tua</div>
                                <div class="data-value d-flex align-items-center gap-2 mt-1">
                                    <span class="fw-bold font-monospace"><?= htmlspecialchars($data['no_hp_ortu'] ?: '-') ?></span>
                                    <?php if (!empty($no_wa)): ?>
                                        <a href="https://wa.me/<?= $no_wa ?>?text=Halo%20Bapak%2FIbu%20Wali%20dari%20<?= urlencode($data['nama_lengkap']) ?>%2C%20kami%20dari%20Panitia%20PSB%20SDI%20Plus%20Nusantara"
                                            target="_blank" class="btn btn-sm btn-success py-0 px-2 rounded-pill small">
                                            <i class="bi bi-whatsapp me-1"></i> Chat WA
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Berkas Dokumen Persyaratan -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h2 class="h6 fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                            <i class="bi bi-folder-check"></i>
                            <span>2. Pemeriksaan Berkas Dokumen</span>
                        </h2>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <!-- 1. Pas Foto -->
                            <div class="col-md-6">
                                <div class="doc-preview-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="fw-semibold small"><i class="bi bi-image text-primary me-1"></i> Foto Profil / Pas Foto (3x4)</span>
                                        <?php if (!empty($data['file_foto'])): ?>
                                            <span class="badge bg-success-subtle text-success small">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger small">Belum ada</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($data['file_foto'])): ?>
                                        <div class="text-center my-2">
                                            <img src="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" class="rounded border shadow-sm" style="max-height: 120px; object-fit: cover;" alt="Pas Foto">
                                        </div>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" target="_blank" class="btn btn-sm btn-outline-primary w-100 mt-2">
                                            <i class="bi bi-eye me-1"></i> Buka Foto Asli
                                        </a>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0 mt-3 text-center">Calon siswa belum mengunggah pas foto.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 2. Kartu Keluarga -->
                            <div class="col-md-6">
                                <div class="doc-preview-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="fw-semibold small"><i class="bi bi-file-earmark-text text-success me-1"></i> Kartu Keluarga (KK)</span>
                                        <?php if (!empty($data['file_kk'])): ?>
                                            <span class="badge bg-success-subtle text-success small">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger small">Belum ada</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($data['file_kk'])): ?>
                                        <div class="p-2 bg-light rounded text-truncate small mb-2 text-muted" title="<?= htmlspecialchars($data['file_kk']) ?>">
                                            <i class="bi bi-paperclip me-1"></i> <?= htmlspecialchars(basename($data['file_kk'])) ?>
                                        </div>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=kk" target="_blank" class="btn btn-sm btn-outline-success w-100 mt-3">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Periksa Dokumen KK
                                        </a>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0 mt-3 text-center">Calon siswa belum mengunggah Kartu Keluarga.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 3. KTP Orang Tua / Wali -->
                            <div class="col-md-6">
                                <div class="doc-preview-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="fw-semibold small"><i class="bi bi-person-vcard text-primary me-1"></i> KTP Orang Tua / Wali</span>
                                        <?php if (!empty($data['file_ktp'])): ?>
                                            <span class="badge bg-success-subtle text-success small">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger small">Belum ada</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($data['file_ktp'])): ?>
                                        <div class="p-2 bg-light rounded text-truncate small mb-2 text-muted" title="<?= htmlspecialchars($data['file_ktp']) ?>">
                                            <i class="bi bi-paperclip me-1"></i> <?= htmlspecialchars(basename($data['file_ktp'])) ?>
                                        </div>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=ktp" target="_blank" class="btn btn-sm btn-outline-primary w-100 mt-3">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Periksa KTP Orang Tua
                                        </a>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0 mt-3 text-center">Calon siswa belum mengunggah KTP Orang Tua.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 4. Akta Kelahiran -->
                            <div class="col-md-6">
                                <div class="doc-preview-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="fw-semibold small"><i class="bi bi-file-earmark-person text-info me-1"></i> Akta Kelahiran</span>
                                        <?php if (!empty($data['file_akta'])): ?>
                                            <span class="badge bg-success-subtle text-success small">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger small">Belum ada</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($data['file_akta'])): ?>
                                        <div class="p-2 bg-light rounded text-truncate small mb-2 text-muted" title="<?= htmlspecialchars($data['file_akta']) ?>">
                                            <i class="bi bi-paperclip me-1"></i> <?= htmlspecialchars(basename($data['file_akta'])) ?>
                                        </div>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=akta" target="_blank" class="btn btn-sm btn-outline-info w-100 mt-3">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Periksa Akta Kelahiran
                                        </a>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0 mt-3 text-center">Calon siswa belum mengunggah Akta Kelahiran.</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- 5. Ijazah / SKL -->
                            <div class="col-md-6">
                                <div class="doc-preview-card h-100">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="fw-semibold small"><i class="bi bi-file-earmark-medical text-warning me-1"></i> Ijazah / SKL</span>
                                        <?php if (!empty($data['file_ijazah'])): ?>
                                            <span class="badge bg-success-subtle text-success small">Tersedia</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger small">Belum ada</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($data['file_ijazah'])): ?>
                                        <div class="p-2 bg-light rounded text-truncate small mb-2 text-muted" title="<?= htmlspecialchars($data['file_ijazah']) ?>">
                                            <i class="bi bi-paperclip me-1"></i> <?= htmlspecialchars(basename($data['file_ijazah'])) ?>
                                        </div>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=ijazah" target="_blank" class="btn btn-sm btn-outline-warning w-100 mt-3">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Periksa Ijazah / SKL
                                        </a>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0 mt-3 text-center">Calon siswa belum mengunggah Ijazah / SKL.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Hasil Jawaban Tes Seleksi -->
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h2 class="h6 fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                            <i class="bi bi-clipboard2-check"></i>
                            <span>3. Hasil Jawaban Tes Seleksi</span>
                        </h2>
                        <?php if ($sudah_dinilai): ?>
                            <span class="badge bg-success-subtle text-success">Sudah Dinilai (<?= (int)$data['nilai_tes'] ?>)</span>
                        <?php elseif ($sudah_tes): ?>
                            <span class="badge bg-info-subtle text-info-emphasis">Menunggu Penilaian Guru</span>
                        <?php else: ?>
                            <span class="badge bg-secondary-subtle text-secondary">Belum Mengerjakan Tes</span>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-4">
                        <?php if (is_array($jawaban_tes)): ?>
                            <?php
                            $kunci = [
                                'matematika' => '5',
                                'huruf' => 'A',
                                'sebelum_makan' => 'Mencuci tangan',
                            ];
                            $benar_obj = 0;
                            foreach ($kunci as $k => $v) {
                                if (($jawaban_tes[$k] ?? '') === $v) {
                                    $benar_obj++;
                                }
                            }
                            ?>
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 p-3 bg-light rounded-3 mb-4 border">
                                <div class="small text-muted">
                                    <i class="bi bi-clock me-1"></i> Dikirim:
                                    <strong><?= !empty($data['waktu_tes']) ? date('d M Y, H:i', strtotime($data['waktu_tes'])) . ' WIB' : '-' ?></strong>
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2">
                                    Soal Pilihan Ganda Benar: <?= $benar_obj ?> / 3
                                </span>
                            </div>

                            <h3 class="h6 fw-bold text-primary mb-3">A. Jawaban Calon Santri</h3>
                            <div class="row g-3 mb-4">
                                <div class="col-sm-6">
                                    <div class="data-label">1. Nama Lengkap Anak</div>
                                    <div class="data-value"><?= htmlspecialchars($jawaban_tes['nama_anak'] ?? '-') ?></div>
                                </div>
                                <div class="col-sm-3">
                                    <div class="data-label">2. Umur</div>
                                    <div class="data-value"><?= htmlspecialchars($jawaban_tes['umur'] ?? '-') ?> Tahun</div>
                                </div>
                                <div class="col-sm-3">
                                    <div class="data-label">3. Warna Kesukaan</div>
                                    <div class="data-value"><?= htmlspecialchars($jawaban_tes['warna'] ?? '-') ?></div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="data-label">4. Hasil 2 + 3</div>
                                    <div class="data-value">
                                        <?= htmlspecialchars($jawaban_tes['matematika'] ?? '-') ?>
                                        <?php if (($jawaban_tes['matematika'] ?? '') === '5'): ?>
                                            <span class="badge bg-success-subtle text-success ms-1">Benar</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger ms-1">Salah (5)</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="data-label">5. Huruf Awal APEL</div>
                                    <div class="data-value">
                                        <?= htmlspecialchars($jawaban_tes['huruf'] ?? '-') ?>
                                        <?php if (($jawaban_tes['huruf'] ?? '') === 'A'): ?>
                                            <span class="badge bg-success-subtle text-success ms-1">Benar</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger ms-1">Salah (A)</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="data-label">6. Sebelum Makan</div>
                                    <div class="data-value">
                                        <?= htmlspecialchars($jawaban_tes['sebelum_makan'] ?? '-') ?>
                                        <?php if (($jawaban_tes['sebelum_makan'] ?? '') === 'Mencuci tangan'): ?>
                                            <span class="badge bg-success-subtle text-success ms-1">Benar</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger ms-1">Salah</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <hr class="my-3">

                            <h3 class="h6 fw-bold text-primary mb-3">B. Jawaban Orang Tua / Wali</h3>
                            <div class="d-flex flex-column gap-3">
                                <div>
                                    <div class="data-label">1. Alasan memilih SDI Plus Nusantara</div>
                                    <div class="data-value bg-light p-2 rounded mt-1"><?= nl2br(htmlspecialchars($jawaban_tes['alasan'] ?? '-')) ?></div>
                                </div>
                                <div>
                                    <div class="data-label">2. Harapan terhadap pendidikan anak</div>
                                    <div class="data-value bg-light p-2 rounded mt-1"><?= nl2br(htmlspecialchars($jawaban_tes['harapan'] ?? '-')) ?></div>
                                </div>
                                <div>
                                    <div class="data-label">3. Kemampuan / karakter yang ingin dikembangkan</div>
                                    <div class="data-value bg-light p-2 rounded mt-1"><?= nl2br(htmlspecialchars($jawaban_tes['karakter'] ?? '-')) ?></div>
                                </div>
                                <div>
                                    <div class="data-label">4. Dukungan belajar di rumah</div>
                                    <div class="data-value bg-light p-2 rounded mt-1"><?= nl2br(htmlspecialchars($jawaban_tes['dukungan'] ?? '-')) ?></div>
                                </div>
                                <div>
                                    <div class="data-label">5. Kelebihan / potensi anak</div>
                                    <div class="data-value bg-light p-2 rounded mt-1"><?= nl2br(htmlspecialchars($jawaban_tes['kelebihan'] ?? '-')) ?></div>
                                </div>
                                <div>
                                    <div class="data-label">6. Kesediaan kerja sama dengan sekolah</div>
                                    <div class="data-value mt-1">
                                        <span class="badge <?= (($jawaban_tes['kerja_sama'] ?? '') === 'Bersedia') ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?> px-3 py-2">
                                            <?= htmlspecialchars($jawaban_tes['kerja_sama'] ?? '-') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-light border text-muted mb-0 d-flex align-items-center gap-2">
                                <i class="bi bi-info-circle fs-5"></i>
                                <span>Calon santri belum mengerjakan tes seleksi online.</span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Form Keputusan Verifikasi & Seleksi (col-lg-5) -->
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm sticky-top" style="top: 85px; z-index: 10;">
                    <div class="card-header bg-primary text-white py-3">
                        <h2 class="h6 fw-bold mb-0 d-flex align-items-center gap-2">
                            <i class="bi bi-pencil-square"></i>
                            <span>Form Keputusan Verifikasi & Seleksi</span>
                        </h2>
                    </div>
                    <div class="card-body p-4">
                        <form action="proses_verifikasi.php" method="POST">
                            <input type="hidden" name="pendaftaran_id" value="<?= $data['id'] ?>">

                            <!-- Status Berkas -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">1. Status Verifikasi Berkas <span class="text-danger">*</span></label>
                                <div class="d-flex flex-column gap-2">
                                    <div class="form-check p-2 border rounded">
                                        <input class="form-check-input ms-1" type="radio" name="status_berkas" id="berkas_pending" value="pending" <?= ($data['status_berkas'] === 'pending') ? 'checked' : '' ?> onchange="toggleCatatanRevisi()">
                                        <label class="form-check-label ms-2 fw-semibold text-warning-emphasis" for="berkas_pending">
                                            <i class="bi bi-hourglass-split"></i> Pending (Menunggu Pemeriksaan)
                                        </label>
                                    </div>
                                    <div class="form-check p-2 border rounded">
                                        <input class="form-check-input ms-1" type="radio" name="status_berkas" id="berkas_diterima" value="diterima" <?= ($data['status_berkas'] === 'diterima') ? 'checked' : '' ?> onchange="toggleCatatanRevisi()">
                                        <label class="form-check-label ms-2 fw-semibold text-success" for="berkas_diterima">
                                            <i class="bi bi-check-circle-fill"></i> Diterima (Berkas Valid & Lengkap)
                                        </label>
                                    </div>
                                    <div class="form-check p-2 border rounded">
                                        <input class="form-check-input ms-1" type="radio" name="status_berkas" id="berkas_revisi" value="revisi" <?= ($data['status_berkas'] === 'revisi') ? 'checked' : '' ?> onchange="toggleCatatanRevisi()">
                                        <label class="form-check-label ms-2 fw-semibold text-danger" for="berkas_revisi">
                                            <i class="bi bi-exclamation-triangle-fill"></i> Perlu Revisi (Kurang / Tidak Jelas)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Catatan Revisi -->
                            <div class="mb-4" id="box_catatan_revisi">
                                <label for="catatan_revisi" class="form-label fw-bold">Catatan Perbaikan / Revisi</label>
                                <textarea class="form-control" id="catatan_revisi" name="catatan_revisi" rows="3" placeholder="Contoh: Foto KK terpotong / buram, mohon unggah ulang foto KK yang terbaca jelas."><?= htmlspecialchars($data['catatan_revisi'] ?? '') ?></textarea>
                                <div class="form-text small text-danger">Catatan ini akan langsung tampil di dashboard siswa saat status berkas diubah ke 'Perlu Revisi'.</div>
                            </div>

                            <hr class="my-3">

                            <!-- Nilai Tes Seleksi -->
                            <div class="mb-3">
                                <label for="nilai_tes" class="form-label fw-bold">2. Nilai Tes Seleksi (0 - 100)</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-clipboard2-check"></i></span>
                                    <input type="number" class="form-control" id="nilai_tes" name="nilai_tes" min="0" max="100" value="<?= $sudah_dinilai ? (int)$data['nilai_tes'] : '' ?>" placeholder="Belum ada nilai (0 - 100)">
                                </div>
                                <div class="form-text small">
                                    <?php if ($sudah_dinilai): ?>
                                        Nilai sudah diinput dan tampil di dashboard siswa.
                                    <?php elseif ($sudah_tes): ?>
                                        Siswa sudah mengerjakan tes. Input nilai agar tampil di dashboard siswa.
                                    <?php else: ?>
                                        Kosongkan jika siswa belum mengikuti tes seleksi.
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Status Kelulusan -->
                            <div class="mb-4">
                                <label class="form-label fw-bold">3. Keputusan Kelulusan <span class="text-danger">*</span></label>
                                <select class="form-select" name="status_kelulusan" id="status_kelulusan">
                                    <option value="pending" <?= ($data['status_kelulusan'] === 'pending') ? 'selected' : '' ?>>Pending (Belum Diumumkan / Proses)</option>
                                    <option value="lulus" <?= ($data['status_kelulusan'] === 'lulus') ? 'selected' : '' ?>>Lulus Seleksi</option>
                                    <option value="tidak_lulus" <?= ($data['status_kelulusan'] === 'tidak_lulus') ? 'selected' : '' ?>>Tidak Lulus Seleksi</option>
                                </select>
                                <div class="form-text small">Status ini akan dapat dicek oleh calon santri di menu Cek Kelulusan.</div>
                            </div>

                            <!-- Submit Buttons -->
                            <div class="d-grid gap-2">
                                <button type="submit" name="simpan_kembali" value="1" class="btn btn-outline-primary fw-semibold">
                                    <i class="bi bi-check2-all me-1"></i> Simpan & Kembali ke Dashboard
                                </button>
                                <a href="dashboard.php" class="btn btn-light border text-secondary">
                                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="container py-4 text-center text-body-secondary border-top mt-5">
        <small>&copy; <?= date('Y') ?> SDI Plus Nusantara PSB Online - Panel Verifikasi Panitia.</small>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleCatatanRevisi() {
            const isRevisi = document.getElementById('berkas_revisi').checked;
            const textarea = document.getElementById('catatan_revisi');
            if (isRevisi) {
                textarea.setAttribute('required', 'required');
                textarea.focus();
            } else {
                textarea.removeAttribute('required');
            }
        }
        // Run on load
        toggleCatatanRevisi();
    </script>
</body>

</html>