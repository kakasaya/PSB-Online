<?php
require 'config.php';
global $koneksi;

// Ambil kata kunci pencarian jika ada
$cari = trim($_GET['cari'] ?? '');

// Hitung total seluruh anak yang diterima (status_kelulusan = 'lulus')
$query_total = mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pendaftaran WHERE status_kelulusan = 'lulus'");
$data_total  = $query_total ? mysqli_fetch_assoc($query_total) : null;
$total_diterima = (int)($data_total['total'] ?? 0);

// Ambil daftar anak yang diterima di SDI Plus Nusantara
$sql = "SELECT p.no_pendaftaran, p.nisn, p.jenis_kelamin, p.tempat_lahir, u.nama_lengkap
        FROM pendaftaran p
        JOIN users u ON p.user_id = u.id
        WHERE p.status_kelulusan = 'lulus'";

if ($cari !== '') {
    $cari_aman = mysqli_real_escape_string($koneksi, $cari);
    $sql .= " AND (u.nama_lengkap LIKE '%$cari_aman%' OR p.no_pendaftaran LIKE '%$cari_aman%' OR p.nisn LIKE '%$cari_aman%')";
}

$sql .= " ORDER BY p.no_pendaftaran ASC, u.nama_lengkap ASC";
$hasil_pengumuman = mysqli_query($koneksi, $sql);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengumuman Kelulusan - SDI Plus Nusantara</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>

<body class="bg-body-tertiary">
    <nav class="navbar navbar-expand-lg bg-white border-bottom no-print">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">SDI Plus Nusantara</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNavigasi" aria-controls="menuNavigasi" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuNavigasi">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item"><a class="nav-link" href="index.php">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link active" aria-current="page" href="pengumuman.php">Pengumuman</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Pendaftaran</a></li>
                    <li class="nav-item"><a class="btn btn-primary btn-sm ms-lg-2" href="login.php">Login</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="text-center mb-4">
            <span class="badge text-bg-primary-subtle text-primary mb-2">Pengumuman Resmi PSB 2026/2027</span>
            <h1 class="h2 fw-bold">Daftar Anak yang Diterima di SDI Plus Nusantara</h1>
            <p class="text-body-secondary mb-0">
                Selamat kepada calon santri yang dinyatakan <strong>Lulus / Diterima</strong> pada seleksi Penerimaan Siswa Baru SDI Plus Nusantara.
            </p>
        </div>

        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="row g-3 align-items-center justify-content-between mb-4">
                    <div class="col-md-5">
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success fs-6 px-3 py-2">
                                <i class="bi bi-people-fill me-1"></i> Total Diterima: <?= $total_diterima ?> Anak
                            </span>
                        </div>
                    </div>
                    <div class="col-md-7 no-print">
                        <form action="pengumuman.php" method="get" class="d-flex gap-2 justify-content-md-end">
                            <input type="text" class="form-control" name="cari" value="<?= htmlspecialchars($cari) ?>" placeholder="Cari nama anak, no. pendaftaran, atau NISN..." style="max-width: 320px;">
                            <button type="submit" class="btn btn-primary text-nowrap">
                                <i class="bi bi-search me-1"></i> Cari
                            </button>
                            <?php if ($cari !== ''): ?>
                                <a href="pengumuman.php" class="btn btn-outline-secondary text-nowrap">Reset</a>
                            <?php endif; ?>
                            <button type="button" onclick="window.print()" class="btn btn-outline-secondary text-nowrap">
                                <i class="bi bi-printer me-1"></i> Cetak
                            </button>
                        </form>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-bordered align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 60px;">No</th>
                                <th>No. Pendaftaran</th>
                                <th>Nama Anak</th>
                                <th>NISN</th>
                                <th>Jenis Kelamin</th>
                                <th>Tempat Lahir</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($hasil_pengumuman && mysqli_num_rows($hasil_pengumuman) > 0): ?>
                                <?php $no = 1; ?>
                                <?php while ($row = mysqli_fetch_assoc($hasil_pengumuman)): ?>
                                    <tr>
                                        <td class="text-center"><?= $no++ ?></td>
                                        <td class="font-monospace fw-semibold"><?= htmlspecialchars($row['no_pendaftaran']) ?></td>
                                        <td class="fw-semibold"><?= htmlspecialchars($row['nama_lengkap']) ?></td>
                                        <td><?= htmlspecialchars($row['nisn'] ?: '-') ?></td>
                                        <td>
                                            <?php
                                            if ($row['jenis_kelamin'] === 'L') {
                                                echo 'Laki-laki';
                                            } elseif ($row['jenis_kelamin'] === 'P') {
                                                echo 'Perempuan';
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </td>
                                        <td><?= htmlspecialchars($row['tempat_lahir'] ?: '-') ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-success">Diterima</span>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-body-secondary">
                                        <?php if ($cari !== ''): ?>
                                            Tidak ditemukan data anak yang diterima dengan kata kunci "<strong><?= htmlspecialchars($cari) ?></strong>".
                                        <?php else: ?>
                                            Belum ada pengumuman nama anak yang diterima saat ini. Silakan cek kembali secara berkala.
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="alert alert-info border-0 shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 no-print" role="alert">
            <div>
                <i class="bi bi-info-circle-fill me-2"></i>
                Bagi calon santri yang dinyatakan <strong>Diterima</strong>, silakan <a href="login.php" class="alert-link">Login</a> untuk melihat detail pengumuman dan mencetak kartu pendaftaran.
            </div>
            <a href="login.php" class="btn btn-sm btn-primary text-nowrap">Masuk ke Akun</a>
        </div>
    </main>

    <footer class="container py-4 text-center text-body-secondary no-print">
        <small>&copy; SDI Plus Nusantara PSB Online 2026/2027</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
