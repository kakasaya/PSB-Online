<?php
session_start();
require '../config.php';
global $koneksi;

// Pastikan user sudah login dan role-nya adalah siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    $_SESSION['pesan-gagal'] = "Silakan login terlebih dahulu sebagai siswa!";
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$nama_user = $_SESSION['nama_lengkap'] ?? 'Siswa';

// Ambil data user & pendaftaran
$query = "SELECT u.nama_lengkap, u.email, u.created_at AS tgl_buat_akun, p.* 
          FROM users u 
          LEFT JOIN pendaftaran p ON u.id = p.user_id 
          WHERE u.id = '$user_id' LIMIT 1";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

$is_registered = isset($data['no_pendaftaran']);
$status_tes = $data['status_tes'] ?? 'belum';
$sudah_dinilai = ($status_tes === 'dinilai' || (int)($data['nilai_tes'] ?? 0) > 0);
$sudah_tes = ($status_tes === 'sudah' || $sudah_dinilai);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - SDI Plus Nusantara</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .card-stat {
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-stat:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.08) !important;
        }

        .data-label {
            font-size: 0.825rem;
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

        .timeline-step {
            position: relative;
            padding-left: 2rem;
            margin-bottom: 1.25rem;
        }

        .timeline-step::before {
            content: '';
            position: absolute;
            left: 0.5rem;
            top: 0.25rem;
            bottom: -1.25rem;
            width: 2px;
            background-color: #dee2e6;
        }

        .timeline-step:last-child::before {
            display: none;
        }

        .timeline-bullet {
            position: absolute;
            left: 0;
            top: 0.15rem;
            width: 1.1rem;
            height: 1.1rem;
            border-radius: 50%;
            background-color: #0d6efd;
            border: 3px solid #cfe2ff;
        }
    </style>
</head>

<body class="bg-body-tertiary">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-white border-bottom sticky-top shadow-sm">
        <div class="container">

            <span class="navbar-brand fw-bold text-primary d-flex align-items-center gap-2">SDI Plus Nusantara</span>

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
        <!-- Flash Message -->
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

        <!-- Welcome Banner -->
        <div class="card border-0 shadow-sm bg-primary text-white mb-4 rounded-3 overflow-hidden">
            <div class="card-body p-4 p-md-5">
                <div class="row align-items-center">
                    <div class="col-lg-8">
                        <span class="badge bg-white text-primary mb-2 fw-semibold">Penerimaan Siswa Baru <?= date('Y') ?>/<?= date('Y') + 1 ?></span>
                        <h1 class="h2 fw-bold mb-2">Selamat Datang, <?= htmlspecialchars($data['nama_lengkap'] ?? $nama_user) ?>!</h1>
                        <p class="mb-0 text-white-50 lead fs-6">
                            Selamat datang di portal pendaftaran online SDI Plus Nusantara. Kelola formulir pendaftaran, pantau verifikasi berkas, dan ketahui hasil seleksi Anda di sini.
                        </p>
                    </div>
                    <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                        <?php if (!$is_registered): ?>
                            <a href="isi_formulir.php" class="btn btn-light text-primary btn-lg fw-bold shadow-sm">
                                <i class="bi bi-pencil-square me-1"></i> Isi Formulir Sekarang
                            </a>
                        <?php else: ?>
                            <a href="cetak_kartu.php" target="_blank" class="btn btn-light text-primary fw-semibold me-2 mb-2">
                                <i class="bi bi-printer me-1"></i> Cetak Kartu Peserta
                            </a>
                            <a href="isi_formulir.php" class="btn btn-outline-light fw-semibold mb-2">
                                <i class="bi bi-pencil-square me-1"></i> Edit Formulir
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$is_registered): ?>
            <!-- JIKA BELUM MENDAFTAR -->
            <div class="row g-4 mb-4">
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <span class="badge bg-warning-subtle text-warning p-2 rounded-3">
                                    <i class="bi bi-info-circle-fill fs-3 text-warning"></i>
                                </span>
                                <div>
                                    <h2 class="h5 fw-bold mb-1">Formulir Pendaftaran Belum Dilengkapi</h2>
                                    <p class="text-muted small mb-0">Anda baru saja mendaftarkan akun. Silakan isi formulir dan unggah berkas untuk mendapatkan Nomor Pendaftaran resmi.</p>
                                </div>
                            </div>

                            <hr class="my-4">

                            <h3 class="h6 fw-bold mb-3">Alur Pengisian Formulir Pendaftaran:</h3>
                            <div class="timeline-step">
                                <span class="timeline-bullet"></span>
                                <h4 class="h6 fw-semibold mb-1">1. Siapkan Berkas</h4>
                                <p class="text-body-secondary small mb-0">Siapkan scan berkas Kartu Keluarga (KK), Akta Kelahiran, Ijazah/Surat Keterangan Lulus (SKL), dan Pas Foto formal (PDF/JPG, maks 2MB).</p>
                            </div>
                            <div class="timeline-step">
                                <span class="timeline-bullet"></span>
                                <h4 class="h6 fw-semibold mb-1">2. Isi Formulir Lengkap</h4>
                                <p class="text-body-secondary small mb-0">Isi biodata calon santri (NISN, NIK, Tempat/Tgl Lahir, dsb) serta informasi orang tua/wali dengan teliti.</p>
                            </div>
                            <div class="timeline-step">
                                <span class="timeline-bullet"></span>
                                <h4 class="h6 fw-semibold mb-1">3. Verifikasi & Pengumuman</h4>
                                <p class="text-body-secondary small mb-0">Setelah formulir disimpan, panitia akan memverifikasi berkas Anda. Pantau status seleksi langsung melalui dashboard ini.</p>
                            </div>

                            <div class="mt-4 pt-2">
                                <a href="isi_formulir.php" class="btn btn-primary px-4 py-2 fw-semibold">
                                    <i class="bi bi-pencil-square me-1"></i> Mulai Pengisian Formulir Pendaftaran
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <h3 class="h6 fw-bold mb-3 d-flex align-items-center gap-2">
                                <i class="bi bi-telephone-inbound-fill text-primary"></i>
                                <span>Informasi & Bantuan</span>
                            </h3>
                            <p class="small text-muted mb-3">
                                Jika Anda mengalami kendala teknis saat melakukan pengisian formulir pendaftaran, hubungi panitia melalui kanal berikut:
                            </p>
                            <ul class="list-unstyled small mb-4">
                                <li class="mb-2 d-flex align-items-center gap-2">
                                    <i class="bi bi-whatsapp text-success fs-5"></i>
                                    <span>WhatsApp: <strong>0812-3456-7890</strong></span>
                                </li>
                                <li class="mb-2 d-flex align-items-center gap-2">
                                    <i class="bi bi-envelope-at text-danger fs-5"></i>
                                    <span>Email: <strong>psb@sdiplusnusantara.sch.id</strong></span>
                                </li>
                                <li class="d-flex align-items-center gap-2">
                                    <i class="bi bi-geo-alt-fill text-primary fs-5"></i>
                                    <span>Sekretariat PSB SDI Plus Nusantara</span>
                                </li>
                            </ul>
                            <div class="p-3 bg-light rounded small text-secondary">
                                <i class="bi bi-clock-history me-1"></i> Jam Layanan: Senin - Jumat, 08.00 - 15.00 WIB
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <!-- JIKA SUDAH MENDAFTAR -->

            <!-- Alert Khusus Jika Berkas Memerlukan Revisi -->
            <?php if ($data['status_berkas'] === 'revisi'): ?>
                <div class="alert alert-danger border-danger d-flex align-items-start mb-4 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-octagon-fill fs-3 text-danger me-3"></i>
                    <div class="flex-grow-1">
                        <h5 class="alert-heading fw-bold mb-1">Perhatian: Berkas Pendaftaran Anda Memerlukan Perbaikan!</h5>
                        <p class="mb-2">Panitia penerimaan santri baru telah memeriksa formulir Anda dan mencatat perbaikan berikut:</p>
                        <div class="p-3 bg-white rounded border border-danger-subtle fw-semibold text-danger mb-3">
                            <i class="bi bi-chat-left-quote-fill me-1"></i> "<?= htmlspecialchars($data['catatan_revisi'] ?: 'Terdapat berkas yang belum sesuai ketentuan, mohon periksa dan unggah ulang.') ?>"
                        </div>
                        <a href="isi_formulir.php" class="btn btn-danger btn-sm fw-semibold">
                            <i class="bi bi-pencil me-1"></i> Perbaiki Formulir Sekarang
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 3 Kartu Ringkasan Status -->
            <div class="row g-3 mb-4">
                <!-- 1. Nomor Pendaftaran -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm card-stat h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="data-label">Nomor Pendaftaran</span>
                                <span class="badge bg-primary-subtle text-primary p-2 rounded-circle">
                                    <i class="bi bi-ticket-perforated-fill fs-5"></i>
                                </span>
                            </div>
                            <h3 class="h4 fw-bold font-monospace text-primary mb-1"><?= htmlspecialchars($data['no_pendaftaran']) ?></h3>
                            <small class="text-muted d-block">
                                <i class="bi bi-calendar3 me-1"></i> Diperbarui: <?= date('d M Y, H:i', strtotime($data['updated_at'])) ?>
                            </small>
                        </div>
                    </div>
                </div>

                <!-- 2. Status Berkas -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm card-stat h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="data-label">Verifikasi Berkas</span>
                                <?php if ($data['status_berkas'] === 'diterima'): ?>
                                    <span class="badge bg-success-subtle text-success p-2 rounded-circle"><i class="bi bi-check-circle-fill fs-5"></i></span>
                                <?php elseif ($data['status_berkas'] === 'revisi'): ?>
                                    <span class="badge bg-danger-subtle text-danger p-2 rounded-circle"><i class="bi bi-exclamation-triangle-fill fs-5"></i></span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning p-2 rounded-circle"><i class="bi bi-hourglass-split fs-5"></i></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($data['status_berkas'] === 'diterima'): ?>
                                    <span class="badge bg-success fs-6 fw-semibold px-3 py-2">Berkas Diterima</span>
                                    <small class="text-muted d-block mt-2">Semua dokumen persyaratan valid dan lengkap.</small>
                                <?php elseif ($data['status_berkas'] === 'revisi'): ?>
                                    <span class="badge bg-danger fs-6 fw-semibold px-3 py-2">Perlu Revisi</span>
                                    <small class="text-danger d-block mt-2">Segera periksa dan perbaiki berkas pendaftaran Anda.</small>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark fs-6 fw-semibold px-3 py-2">Menunggu Verifikasi</span>
                                    <small class="text-muted d-block mt-2">Dokumen Anda sedang dalam antrean pemeriksaan panitia.</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Status Seleksi / Kelulusan -->
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm card-stat h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <span class="data-label">Hasil Seleksi</span>
                                <?php if ($data['status_kelulusan'] === 'lulus'): ?>
                                    <span class="badge bg-success-subtle text-success p-2 rounded-circle"><i class="bi bi-trophy-fill fs-5"></i></span>
                                <?php elseif ($data['status_kelulusan'] === 'tidak_lulus'): ?>
                                    <span class="badge bg-danger-subtle text-danger p-2 rounded-circle"><i class="bi bi-x-circle-fill fs-5"></i></span>
                                <?php elseif (!$sudah_tes): ?>
                                    <span class="badge bg-warning-subtle text-warning p-2 rounded-circle"><i class="bi bi-pencil-square fs-5"></i></span>
                                <?php elseif (!$sudah_dinilai): ?>
                                    <span class="badge bg-info-subtle text-info p-2 rounded-circle"><i class="bi bi-hourglass-split fs-5"></i></span>
                                <?php else: ?>
                                    <span class="badge bg-primary-subtle text-primary p-2 rounded-circle"><i class="bi bi-clipboard2-check-fill fs-5"></i></span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <?php if ($data['status_kelulusan'] === 'lulus'): ?>
                                    <span class="badge bg-success fs-6 fw-semibold px-3 py-2">LULUS SELEKSI</span>
                                    <div class="mt-2">
                                        <small class="text-success fw-bold">Selamat! Anda dinyatakan Lulus.</small>
                                        <?php if ($sudah_dinilai): ?>
                                            <small class="text-muted d-block mt-1">Nilai Tes: <strong class="text-dark"><?= (int)$data['nilai_tes'] ?></strong></small>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($data['status_kelulusan'] === 'tidak_lulus'): ?>
                                    <span class="badge bg-danger fs-6 fw-semibold px-3 py-2">TIDAK LULUS</span>
                                    <small class="text-muted d-block mt-2">Mohon maaf, Anda belum memenuhi kualifikasi seleksi.</small>
                                    <?php if ($sudah_dinilai): ?>
                                        <small class="text-muted d-block mt-1">Nilai Tes: <strong class="text-dark"><?= (int)$data['nilai_tes'] ?></strong></small>
                                    <?php endif; ?>
                                <?php elseif (!$sudah_tes): ?>
                                    <span class="badge bg-warning text-dark fs-6 fw-semibold px-3 py-2">Belum Tes</span>
                                    <small class="text-muted d-block mt-2">Silakan ikuti tes seleksi penerimaan siswa baru.</small>
                                    <a href="../tes.php" class="btn btn-primary btn-sm fw-semibold mt-2">
                                        <i class="bi bi-pencil-square me-1"></i> Mulai Tes Seleksi
                                    </a>
                                <?php elseif (!$sudah_dinilai): ?>
                                    <span class="badge bg-info text-dark fs-6 fw-semibold px-3 py-2">Masih Proses</span>
                                    <small class="text-muted d-block mt-2">Tes telah dikerjakan. Menunggu guru menginput nilai dan hasil seleksi.</small>
                                <?php else: ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-6 fw-semibold px-3 py-2">Nilai Tersedia</span>
                                    <div class="mt-2">
                                        <small class="text-muted d-block">Nilai Tes: <strong class="text-primary fs-6"><?= (int)$data['nilai_tes'] ?></strong></small>
                                        <small class="text-muted d-block mt-1">Keputusan kelulusan sedang dalam tahap finalisasi panitia.</small>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Pendaftaran & Berkas -->
            <div class="row g-4">
                <!-- Kolom Kiri: Biodata Lengkap -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                            <h2 class="h5 fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                                <i class="bi bi-person-lines-fill"></i>
                                <span>Biodata Calon Siswa</span>
                            </h2>

                        </div>
                        <div class="card-body p-4">
                            <div class="row g-3">
                                <div class="col-sm-6">
                                    <div class="data-label">Nama Lengkap</div>
                                    <div class="data-value"><?= htmlspecialchars($data['nama_lengkap']) ?></div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="data-label">Email Akun</div>
                                    <div class="data-value"><?= htmlspecialchars($data['email']) ?></div>
                                </div>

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
                                        <?= ($data['jenis_kelamin'] === 'L') ? 'Laki-laki' : (($data['jenis_kelamin'] === 'P') ? 'Perempuan' : '-') ?>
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
                                    <div class="data-label">Nama Ayah Kandung</div>
                                    <div class="data-value"><?= htmlspecialchars($data['nama_ayah'] ?: '-') ?></div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="data-label">Nama Ibu Kandung</div>
                                    <div class="data-value"><?= htmlspecialchars($data['nama_ibu'] ?: '-') ?></div>
                                </div>

                                <div class="col-sm-6">
                                    <div class="data-label">No. HP / WhatsApp Orang Tua</div>
                                    <div class="data-value">
                                        <i class="bi bi-whatsapp text-success me-1"></i>
                                        <?= htmlspecialchars($data['no_hp_ortu'] ?: '-') ?>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="data-label">Terdaftar Sejak</div>
                                    <div class="data-value">
                                        <?= date('d M Y', strtotime($data['tgl_buat_akun'])) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Berkas Terunggah & Pas Foto -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-white border-bottom py-3">
                            <h2 class="h5 fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                                <i class="bi bi-paperclip"></i>
                                <span>Dokumen & Berkas Terunggah</span>
                            </h2>
                        </div>
                        <div class="card-body p-4">
                            <!-- Foto Calon Siswa -->
                            <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 mb-3">
                                <?php if (!empty($data['file_foto'])): ?>
                                    <img src="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" alt="Pas Foto Siswa" class="rounded border shadow-sm" style="width: 70px; height: 95px; object-fit: cover;">
                                <?php else: ?>
                                    <div class="rounded border bg-white d-flex align-items-center justify-content-center text-muted" style="width: 70px; height: 95px;">
                                        <i class="bi bi-person-bounding-box fs-2"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <span class="data-label">Foto Profil / Pas Foto (3x4)</span>
                                    <div class="mt-1">
                                        <?php if (!empty($data['file_foto'])): ?>
                                            <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2">
                                                <i class="bi bi-eye me-1"></i> Lihat Foto
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger">Belum diunggah</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- List Berkas -->
                            <ul class="list-group list-group-flush small">
                                <!-- KK -->
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-file-earmark-text-fill text-primary fs-5"></i>
                                        <div>
                                            <div class="fw-semibold">Kartu Keluarga (KK)</div>
                                            <small class="text-muted">
                                                <?= !empty($data['file_kk']) ? 'Berkas tersimpan' : 'Belum diunggah' ?>
                                            </small>
                                        </div>
                                    </div>
                                    <?php if (!empty($data['file_kk'])): ?>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=kk" target="_blank" class="btn btn-sm btn-light border">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">-</span>
                                    <?php endif; ?>
                                </li>

                                <!-- KTP Orang Tua -->
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-person-vcard-fill text-info fs-5"></i>
                                        <div>
                                            <div class="fw-semibold">KTP Orang Tua / Wali</div>
                                            <small class="text-muted">
                                                <?= !empty($data['file_ktp']) ? 'Berkas tersimpan' : 'Belum diunggah' ?>
                                            </small>
                                        </div>
                                    </div>
                                    <?php if (!empty($data['file_ktp'])): ?>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=ktp" target="_blank" class="btn btn-sm btn-light border">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">-</span>
                                    <?php endif; ?>
                                </li>

                                <!-- Akta Kelahiran -->
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-file-earmark-person-fill text-success fs-5"></i>
                                        <div>
                                            <div class="fw-semibold">Akta Kelahiran</div>
                                            <small class="text-muted">
                                                <?= !empty($data['file_akta']) ? 'Berkas tersimpan' : 'Belum diunggah' ?>
                                            </small>
                                        </div>
                                    </div>
                                    <?php if (!empty($data['file_akta'])): ?>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=akta" target="_blank" class="btn btn-sm btn-light border">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">-</span>
                                    <?php endif; ?>
                                </li>

                                <!-- Ijazah / SKL -->
                                <li class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-file-earmark-medical-fill text-warning fs-5"></i>
                                        <div>
                                            <div class="fw-semibold">Ijazah / SKL</div>
                                            <small class="text-muted">
                                                <?= !empty($data['file_ijazah']) ? 'Berkas tersimpan' : 'Belum diunggah' ?>
                                            </small>
                                        </div>
                                    </div>
                                    <?php if (!empty($data['file_ijazah'])): ?>
                                        <a href="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=ijazah" target="_blank" class="btn btn-sm btn-light border">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary">-</span>
                                    <?php endif; ?>
                                </li>
                            </ul>

                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <footer class="container py-4 text-center text-body-secondary border-top mt-5">
        <small>&copy; <?= date('Y') ?> SDI Plus Nusantara PSB Online. Hak Cipta Dilindungi.</small>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>