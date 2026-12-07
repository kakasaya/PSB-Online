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

// 1. Ambil Data Statistik untuk Kartu Ringkasan
$stat_total_pendaftar = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran"))['total'] ?? 0;
$stat_berkas_pending  = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran WHERE status_berkas = 'pending'"))['total'] ?? 0;
$stat_berkas_revisi   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran WHERE status_berkas = 'revisi'"))['total'] ?? 0;
$stat_berkas_diterima = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran WHERE status_berkas = 'diterima'"))['total'] ?? 0;
$stat_lulus           = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran WHERE status_kelulusan = 'lulus'"))['total'] ?? 0;
$stat_tidak_lulus     = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pendaftaran WHERE status_kelulusan = 'tidak_lulus'"))['total'] ?? 0;
$stat_total_akun      = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users WHERE role = 'siswa'"))['total'] ?? 0;

// 2. Filter & Pencarian
$keyword          = mysqli_real_escape_string($koneksi, trim($_GET['q'] ?? ''));
$filter_berkas    = mysqli_real_escape_string($koneksi, trim($_GET['status_berkas'] ?? ''));
$filter_kelulusan = mysqli_real_escape_string($koneksi, trim($_GET['status_kelulusan'] ?? ''));

$where_clauses = ["1=1"];

if (!empty($keyword)) {
    $where_clauses[] = "(u.nama_lengkap LIKE '%$keyword%' OR p.no_pendaftaran LIKE '%$keyword%' OR p.nisn LIKE '%$keyword%' OR p.nik LIKE '%$keyword%')";
}
if (!empty($filter_berkas)) {
    $where_clauses[] = "p.status_berkas = '$filter_berkas'";
}
if (!empty($filter_kelulusan)) {
    $where_clauses[] = "p.status_kelulusan = '$filter_kelulusan'";
}

$where_sql = implode(' AND ', $where_clauses);

// 3. Query Data Pendaftar
$query_pendaftar = "SELECT p.*, u.nama_lengkap, u.email 
                    FROM pendaftaran p 
                    JOIN users u ON p.user_id = u.id 
                    WHERE $where_sql 
                    ORDER BY p.updated_at DESC";
$result_pendaftar = mysqli_query($koneksi, $query_pendaftar);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin / Guru - PSB Online SDI Plus Nusantara</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .stat-card {
            border-radius: 10px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0, 0, 0, 0.08) !important;
        }

        .table th {
            font-size: 0.825rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background-color: #f8fafc;
        }

        .table td {
            vertical-align: middle;
            font-size: 0.92rem;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                background: #fff;
            }

            .card {
                border: 1px solid #ddd !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>

<body class="bg-body-tertiary">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-dark navbar-dark sticky-top shadow-sm no-print">
        <div class="container-fluid px-lg-4">
            <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="dashboard.php">
                <i class="bi bi-shield-check text-primary fs-4"></i>
                <span>SDI Plus Nusantara</span>
            </a>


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
    </nav>

    <!-- Main Content -->
    <main class="container-fluid px-lg-4 py-4">
        <!-- Flash Messages -->
        <?php if (isset($_SESSION['pesan-sukses'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm no-print" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= $_SESSION['pesan-sukses']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['pesan-sukses']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['pesan-gagal'])): ?>
            <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?= $_SESSION['pesan-gagal']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['pesan-gagal']); ?>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h1 class="h3 fw-bold mb-1">Dashboard Panitia PSB Online</h1>
                <p class="text-muted small mb-0">Kelola dan verifikasi berkas pendaftaran calon santri baru SDI Plus Nusantara.</p>
            </div>
            <div class="no-print d-flex gap-2">
                <button onclick="window.print()" class="btn btn-outline-secondary btn-sm fw-semibold">
                    <i class="bi bi-printer me-1"></i> Cetak Rekap
                </button>
                <a href="dashboard.php" class="btn btn-primary btn-sm fw-semibold">
                    <i class="bi bi-arrow-clockwise me-1"></i> Muat Ulang Data
                </a>
            </div>
        </div>

        <!-- 6 Kartu Statistik (KPI) -->
        <div class="row g-3 mb-4">
            <!-- 1. Total Pendaftar -->
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm stat-card bg-white h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Pendaftar</span>
                            <span class="badge bg-primary-subtle text-primary p-2 rounded-3"><i class="bi bi-people-fill fs-6"></i></span>
                        </div>
                        <h3 class="h4 fw-bold mb-0 text-primary"><?= number_format($stat_total_pendaftar) ?></h3>
                        <small class="text-muted">Dari <?= number_format($stat_total_akun) ?> akun santri</small>
                    </div>
                </div>
            </div>

            <!-- 2. Menunggu Verifikasi -->
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm stat-card bg-white h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Menunggu</span>
                            <span class="badge bg-warning-subtle text-warning p-2 rounded-3"><i class="bi bi-hourglass-split fs-6"></i></span>
                        </div>
                        <h3 class="h4 fw-bold mb-0 text-warning-emphasis"><?= number_format($stat_berkas_pending) ?></h3>
                        <small class="text-muted">Berkas perlu diperiksa</small>
                    </div>
                </div>
            </div>

            <!-- 3. Perlu Revisi -->
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm stat-card bg-white h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Revisi</span>
                            <span class="badge bg-danger-subtle text-danger p-2 rounded-3"><i class="bi bi-exclamation-triangle-fill fs-6"></i></span>
                        </div>
                        <h3 class="h4 fw-bold mb-0 text-danger"><?= number_format($stat_berkas_revisi) ?></h3>
                        <small class="text-muted">Berkas belum lengkap</small>
                    </div>
                </div>
            </div>

            <!-- 4. Berkas Diterima -->
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm stat-card bg-white h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Diterima</span>
                            <span class="badge bg-success-subtle text-success p-2 rounded-3"><i class="bi bi-check-circle-fill fs-6"></i></span>
                        </div>
                        <h3 class="h4 fw-bold mb-0 text-success"><?= number_format($stat_berkas_diterima) ?></h3>
                        <small class="text-muted">Berkas terverifikasi</small>
                    </div>
                </div>
            </div>

            <!-- 5. Lulus Seleksi -->
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm stat-card bg-white h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Lulus</span>
                            <span class="badge bg-success-subtle text-success p-2 rounded-3"><i class="bi bi-trophy-fill fs-6"></i></span>
                        </div>
                        <h3 class="h4 fw-bold mb-0 text-success"><?= number_format($stat_lulus) ?></h3>
                        <small class="text-muted">Santri lulus seleksi</small>
                    </div>
                </div>
            </div>

            <!-- 6. Tidak Lulus -->
            <div class="col-sm-6 col-xl-2">
                <div class="card border-0 shadow-sm stat-card bg-white h-100">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="text-muted small fw-semibold text-uppercase">Tidak Lulus</span>
                            <span class="badge bg-secondary-subtle text-secondary p-2 rounded-3"><i class="bi bi-x-circle-fill fs-6"></i></span>
                        </div>
                        <h3 class="h4 fw-bold mb-0 text-secondary"><?= number_format($stat_tidak_lulus) ?></h3>
                        <small class="text-muted">Belum memenuhi syarat</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="card border-0 shadow-sm mb-4 no-print">
            <div class="card-body p-3">
                <form action="dashboard.php" method="GET" class="row g-2 align-items-center">
                    <!-- Search Input -->
                    <div class="col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" class="form-control border-start-0" name="q" placeholder="Cari nama, nomor pendaftaran, NISN..." value="<?= htmlspecialchars($keyword) ?>">
                        </div>
                    </div>

                    <!-- Filter Status Berkas -->
                    <div class="col-md-3">
                        <select class="form-select" name="status_berkas">
                            <option value="">-- Semua Status Berkas --</option>
                            <option value="pending" <?= ($filter_berkas === 'pending') ? 'selected' : '' ?>>Pending (Menunggu)</option>
                            <option value="revisi" <?= ($filter_berkas === 'revisi') ? 'selected' : '' ?>>Perlu Revisi</option>
                            <option value="diterima" <?= ($filter_berkas === 'diterima') ? 'selected' : '' ?>>Diterima (Valid)</option>
                        </select>
                    </div>

                    <!-- Filter Status Kelulusan -->
                    <div class="col-md-3">
                        <select class="form-select" name="status_kelulusan">
                            <option value="">-- Semua Status Kelulusan --</option>
                            <option value="pending" <?= ($filter_kelulusan === 'pending') ? 'selected' : '' ?>>Pending (Belum Diumumkan)</option>
                            <option value="lulus" <?= ($filter_kelulusan === 'lulus') ? 'selected' : '' ?>>Lulus</option>
                            <option value="tidak_lulus" <?= ($filter_kelulusan === 'tidak_lulus') ? 'selected' : '' ?>>Tidak Lulus</option>
                        </select>
                    </div>

                    <!-- Tombol Aksi Filter -->
                    <div class="col-md-2 d-flex gap-2">
                        <button type="submit" class="btn btn-primary w-100 fw-semibold">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>
                        <?php if (!empty($keyword) || !empty($filter_berkas) || !empty($filter_kelulusan)): ?>
                            <a href="dashboard.php" class="btn btn-outline-secondary" title="Reset Filter">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabel Data Pendaftar -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h2 class="h6 fw-bold mb-0 text-primary d-flex align-items-center gap-2">
                    <i class="bi bi-card-checklist fs-5"></i>
                    <span>Daftar Pendaftar Calon Santri (<?= mysqli_num_rows($result_pendaftar) ?> Data)</span>
                </h2>
                <small class="text-muted">Klik tombol <strong>Verifikasi</strong> untuk memeriksa berkas dan memberi nilai tes.</small>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="text-center" width="4%">No</th>
                            <th class="text-center" width="6%">Foto</th>
                            <th width="15%">No. Pendaftaran</th>
                            <th width="20%">Nama Calon Siswa & NISN</th>
                            <th class="text-center" width="6%">L/P</th>
                            <th width="14%">Kontak Ortu</th>
                            <th class="text-center" width="12%">Status Berkas</th>
                            <th class="text-center" width="7%">Nilai</th>
                            <th class="text-center" width="10%">Kelulusan</th>
                            <th class="text-center no-print" width="12%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($result_pendaftar) > 0): ?>
                            <?php $nomor = 1;
                            while ($row = mysqli_fetch_assoc($result_pendaftar)): ?>
                                <tr>
                                    <!-- No -->
                                    <td class="text-center text-muted fw-bold"><?= $nomor++ ?></td>

                                    <!-- Foto Thumbnail -->
                                    <td class="text-center">
                                        <?php if (!empty($row['file_foto'])): ?>
                                            <a href="../lihat_berkas.php?id=<?= $row['id'] ?>&jenis=foto" target="_blank">
                                                <img src="../lihat_berkas.php?id=<?= $row['id'] ?>&jenis=foto" alt="Foto" class="rounded border shadow-sm" style="width: 38px; height: 48px; object-fit: cover;">
                                            </a>
                                        <?php else: ?>
                                            <div class="rounded border bg-light d-inline-flex align-items-center justify-content-center text-muted" style="width: 38px; height: 48px;">
                                                <i class="bi bi-person"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Nomor Pendaftaran -->
                                    <td>
                                        <div class="fw-bold text-primary font-monospace"><?= htmlspecialchars($row['no_pendaftaran']) ?></div>
                                        <small class="text-muted" style="font-size: 0.75rem;">
                                            <i class="bi bi-clock me-1"></i><?= date('d/m/Y H:i', strtotime($row['updated_at'])) ?>
                                        </small>
                                    </td>

                                    <!-- Nama & NISN -->
                                    <td>
                                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['nama_lengkap']) ?></div>
                                        <div class="small text-muted font-monospace">NISN: <?= htmlspecialchars($row['nisn'] ?: '-') ?></div>
                                    </td>

                                    <!-- Jenis Kelamin -->
                                    <td class="text-center">
                                        <?php if ($row['jenis_kelamin'] === 'L'): ?>
                                            <span class="badge bg-primary-subtle text-primary" title="Laki-laki">L</span>
                                        <?php elseif ($row['jenis_kelamin'] === 'P'): ?>
                                            <span class="badge bg-danger-subtle text-danger" title="Perempuan">P</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Kontak Orang Tua -->
                                    <td>
                                        <div class="small fw-semibold text-truncate" style="max-width: 140px;"><?= htmlspecialchars($row['nama_ayah'] ?: $row['nama_ibu'] ?: '-') ?></div>
                                        <?php
                                        $wa_clean = preg_replace('/[^0-9]/', '', $row['no_hp_ortu'] ?? '');
                                        if (str_starts_with($wa_clean, '0')) $wa_clean = '62' . substr($wa_clean, 1);
                                        ?>
                                        <?php if (!empty($wa_clean)): ?>
                                            <a href="https://wa.me/<?= $wa_clean ?>?text=Halo%20Bapak%2FIbu%20Wali%20dari%20<?= urlencode($row['nama_lengkap']) ?>" target="_blank" class="small text-decoration-none text-success">
                                                <i class="bi bi-whatsapp me-1"></i><?= htmlspecialchars($row['no_hp_ortu']) ?>
                                            </a>
                                        <?php else: ?>
                                            <small class="text-muted">-</small>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Status Berkas -->
                                    <td class="text-center">
                                        <?php if ($row['status_berkas'] === 'diterima'): ?>
                                            <span class="badge bg-success-subtle text-success py-1 px-2 border border-success-subtle">
                                                <i class="bi bi-check-circle me-1"></i> Diterima
                                            </span>
                                        <?php elseif ($row['status_berkas'] === 'revisi'): ?>
                                            <span class="badge bg-danger-subtle text-danger py-1 px-2 border border-danger-subtle" title="<?= htmlspecialchars($row['catatan_revisi'] ?? '') ?>">
                                                <i class="bi bi-exclamation-triangle me-1"></i> Revisi
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis py-1 px-2 border border-warning-subtle">
                                                <i class="bi bi-hourglass-split me-1"></i> Pending
                                            </span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Nilai Tes -->
                                    <?php
                                    $st_tes = $row['status_tes'] ?? 'belum';
                                    $ada_nilai = ($st_tes === 'dinilai' || (int)($row['nilai_tes'] ?? 0) > 0);
                                    ?>
                                    <td class="text-center fw-bold">
                                        <?php if ($ada_nilai): ?>
                                            <span><?= (int)$row['nilai_tes'] ?></span>
                                        <?php elseif ($st_tes === 'sudah'): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis py-1 px-2">Proses</span>
                                        <?php else: ?>
                                            <span class="text-muted small fw-normal">Belum Tes</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Status Kelulusan -->
                                    <td class="text-center">
                                        <?php if ($row['status_kelulusan'] === 'lulus'): ?>
                                            <span class="badge bg-success py-1 px-2">Lulus</span>
                                        <?php elseif ($row['status_kelulusan'] === 'tidak_lulus'): ?>
                                            <span class="badge bg-danger py-1 px-2">Tidak Lulus</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary py-1 px-2">Pending</span>
                                        <?php endif; ?>
                                    </td>

                                    <!-- Aksi -->
                                    <td class="text-center no-print">
                                        <div class="btn-group btn-group-sm">
                                            <a href="verifikasi.php?id=<?= $row['id'] ?>" class="btn btn-primary" title="Verifikasi & Seleksi">
                                                <i class="bi bi-pencil-square me-1"></i> Verifikasi
                                            </a>
                                            <button type="button" class="btn btn-primary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                                <span class="visually-hidden">Toggle Dropdown</span>
                                            </button>
                                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                                <li>
                                                    <a class="dropdown-item" href="verifikasi.php?id=<?= $row['id'] ?>">
                                                        <i class="bi bi-eye text-primary me-2"></i> Periksa Detail Berkas
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item" href="../siswa/cetak_kartu.php" target="_blank">
                                                        <i class="bi bi-printer text-success me-2"></i> Cetak Kartu Pendaftaran
                                                    </a>
                                                </li>
                                                <li>
                                                    <hr class="dropdown-divider">
                                                </li>
                                                <li>
                                                    <a class="dropdown-item text-danger" href="proses_verifikasi.php?action=hapus&id=<?= $row['id'] ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data pendaftaran <?= htmlspecialchars($row['nama_lengkap']) ?>? Data dan berkas yang dihapus tidak dapat dikembalikan.');">
                                                        <i class="bi bi-trash3 text-danger me-2"></i> Hapus Pendaftaran
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                    Tidak ada data pendaftaran yang sesuai dengan filter atau kata kunci pencarian.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <footer class="container-fluid px-lg-4 py-4 text-center text-body-secondary border-top mt-5 no-print">
        <small>&copy; <?= date('Y') ?> SDI Plus Nusantara PSB Online - Panel Panitia / Guru.</small>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>