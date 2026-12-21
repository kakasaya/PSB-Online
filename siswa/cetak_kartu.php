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

$user_id = (int)$_SESSION['user_id'];

// Ambil data pendaftaran siswa
$query = "SELECT u.nama_lengkap, u.email, p.* 
          FROM users u 
          JOIN pendaftaran p ON u.id = p.user_id 
          WHERE u.id = '$user_id' LIMIT 1";
$result = mysqli_query($koneksi, $query);
$data = mysqli_fetch_assoc($result);

if (!$data) {
    $_SESSION['pesan-gagal'] = "Anda belum mengisi formulir pendaftaran!";
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Bukti Pendaftaran - <?= htmlspecialchars($data['no_pendaftaran']) ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            color: #212529;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .print-container {
            max-width: 800px;
            margin: 20px auto;
            background: #fff;
            padding: 35px 45px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.08);
            border-radius: 6px;
        }

        .kop-surat {
            border-bottom: 3px double #000;
            padding-bottom: 15px;
            margin-bottom: 25px;
        }

        .table-biodata td {
            padding: 6px 10px;
            font-size: 0.95rem;
        }

        .foto-box {
            width: 120px;
            height: 160px;
            border: 2px dashed #999;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: #fafafa;
        }

        .foto-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        @media print {
            body {
                background-color: #fff;
            }

            .no-print {
                display: none !important;
            }

            .print-container {
                box-shadow: none;
                margin: 0;
                padding: 10px;
                max-width: 100%;
            }
        }
    </style>
</head>

<body>
    <!-- Top Action Toolbar (Hidden during print) -->
    <div class="container my-3 no-print">
        <div class="d-flex justify-content-between align-items-center bg-white p-3 rounded shadow-sm border">
            <div>
                <a href="dashboard.php" class="btn btn-outline-secondary btn-sm me-2">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
                <span class="text-muted small">Cetak kartu ini sebagai bukti resmi pendaftaran Anda.</span>
            </div>
            <div>
                <button onclick="window.print()" class="btn btn-primary btn-sm fw-semibold px-3">
                    <i class="bi bi-printer-fill me-1"></i> Cetak Dokumen
                </button>
            </div>
        </div>
    </div>

    <!-- Printable Card Container -->
    <div class="print-container">
        <!-- KOP SURAT -->
        <div class="kop-surat d-flex align-items-center justify-content-between">
            <div class="text-center w-100">
                <h4 class="fw-bold mb-1" style="letter-spacing: 1px;">YAYASAN PENDIDIKAN NUSANTARA</h4>
                <h3 class="fw-bold text-primary mb-1">SDI PLUS NUSANTARA</h3>
                <p class="mb-0 text-muted small">
                    Jl. Pendidikan Karakter Bangsa No. 45, Jakarta | Telp: (021) 7890-1234<br>
                    Website: www.sdiplusnusantara.sch.id | Email: info@sdiplusnusantara.sch.id
                </p>
            </div>
        </div>

        <!-- JUDUL KARTU -->
        <div class="text-center my-3">
            <h5 class="fw-bold text-uppercase mb-1" style="text-decoration: underline;">KARTU TANDA BUKTI PENDAFTARAN</h5>
            <span class="badge bg-primary-subtle text-primary fw-semibold px-3 py-1">PENERIMAAN SANTRI BARU TAHUN AJARAN <?= date('Y') ?>/<?= date('Y') + 1 ?></span>
        </div>

        <!-- BIODATA & FOTO -->
        <div class="row g-4 mt-2">
            <div class="col-8">
                <table class="table-biodata w-100">
                    <tr>
                        <td width="35%" class="text-muted">Nomor Pendaftaran</td>
                        <td width="5%">:</td>
                        <td class="fw-bold text-primary fs-6 font-monospace"><?= htmlspecialchars($data['no_pendaftaran']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Nama Lengkap</td>
                        <td>:</td>
                        <td class="fw-bold"><?= htmlspecialchars($data['nama_lengkap']) ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">NISN</td>
                        <td>:</td>
                        <td class="font-monospace"><?= htmlspecialchars($data['nisn'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">NIK</td>
                        <td>:</td>
                        <td class="font-monospace"><?= htmlspecialchars($data['nik'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Tempat, Tgl Lahir</td>
                        <td>:</td>
                        <td>
                            <?= htmlspecialchars($data['tempat_lahir'] ?: '-') ?>,
                            <?= !empty($data['tanggal_lahir']) ? date('d F Y', strtotime($data['tanggal_lahir'])) : '-' ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="text-muted">Jenis Kelamin</td>
                        <td>:</td>
                        <td><?= ($data['jenis_kelamin'] === 'L') ? 'Laki-laki' : (($data['jenis_kelamin'] === 'P') ? 'Perempuan' : '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Alamat</td>
                        <td>:</td>
                        <td><?= htmlspecialchars($data['alamat'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Nama Orang Tua/Wali</td>
                        <td>:</td>
                        <td>Ayah: <?= htmlspecialchars($data['nama_ayah'] ?: '-') ?> / Ibu: <?= htmlspecialchars($data['nama_ibu'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">No. HP / WhatsApp</td>
                        <td>:</td>
                        <td><?= htmlspecialchars($data['no_hp_ortu'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="text-muted">Status Berkas</td>
                        <td>:</td>
                        <td>
                            <?php
                            if ($data['status_berkas'] === 'diterima') echo 'DITERIMA (TERVERIFIKASI)';
                            elseif ($data['status_berkas'] === 'revisi') echo 'MEMERLUKAN REVISI';
                            else echo 'MENUNGGU VERIFIKASI';
                            ?>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="col-4 d-flex flex-column align-items-center justify-content-start pt-2">
                <div class="foto-box rounded mb-2">
                    <?php if (!empty($data['file_foto'])): ?>
                        <img src="../lihat_berkas.php?id=<?= $data['id'] ?>&jenis=foto" alt="Pas Foto">
                    <?php else: ?>
                        <div class="text-center p-2 text-muted small">
                            <i class="bi bi-person fs-1 d-block"></i>
                            Foto 3x4
                        </div>
                    <?php endif; ?>
                </div>
                <small class="text-muted text-center">Pas Foto 3x4</small>
            </div>
        </div>

        <!-- PETUNJUK PESERTA -->
        <div class="card bg-light border-0 my-4">
            <div class="card-body p-3">
                <h6 class="fw-bold mb-2 small text-uppercase">Petunjuk & Ketentuan Peserta:</h6>
                <ol class="small mb-0 ps-3 text-secondary">
                    <li>Kartu pendaftaran ini wajib dicetak dan dibawa saat jadwal verifikasi fisik dan tes wawancara.</li>
                    <li>Membawa berkas asli dan fotokopi (Kartu Keluarga, KTP Orang Tua, Akta Kelahiran, dan Ijazah/SKL).</li>
                    <li>Pantau perkembangan seleksi dan pengumuman kelulusan di portal PSB Online: <strong>www.sdiplusnusantara.sch.id</strong>.</li>
                </ol>
            </div>
        </div>

        <!-- TANDA TANGAN -->
        <div class="row text-center mt-5">
            <div class="col-6">
                <p class="mb-1 small text-muted">Mengetahui,</p>
                <p class="fw-semibold mb-5">Orang Tua / Wali Calon Siswa</p>
                <p class="fw-bold mb-0 text-decoration-underline">( <?= htmlspecialchars($data['nama_ayah'] ?: $data['nama_ibu'] ?: '...........................') ?> )</p>
            </div>
            <div class="col-6">
                <p class="mb-1 small text-muted">Jakarta, <?= date('d F Y') ?></p>
                <p class="fw-semibold mb-5">Panitia PSB SDI Plus Nusantara</p>
                <p class="fw-bold mb-0 text-decoration-underline">( Panitia PSB Online )</p>
            </div>
        </div>
    </div>
</body>

</html>