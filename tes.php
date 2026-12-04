
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tes PSB Online</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="index.php">SDI Plus Nusantara</a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="index.php">Beranda</a>
            <a class="nav-link" href="cek_kelulusan.php">Cek Kelulusan</a>
            <a class="nav-link" href="register.php">Daftar</a>
            <a class="nav-link" href="login.php">Login</a>
            <a class="nav-link active" href="tes.php">Tes PSB</a>
        </div>
    </div>
</nav>

<div class="container my-5">

    <div class="card shadow">
        <div class="card-header bg-primary text-white text-center">
            <h3>Tes Penerimaan Santri Baru</h3>
            <p class="mb-0">SDI Plus Nusantara</p>
        </div>

        <div class="card-body p-4">

            <form action="tes.php" method="POST">

                <h5 class="text-primary mb-3">A. Pertanyaan Calon Santri</h5>

                <div class="mb-3">
                    <label class="form-label">1. Siapa nama lengkap kamu?</label>
                    <input type="text" name="nama_anak" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">2. Berapa umur kamu sekarang?</label>
                    <input type="number" name="umur" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">3. Apa warna kesukaan kamu?</label>
                    <input type="text" name="warna" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">4. Berapa hasil dari 2 + 3?</label>
                    <div>
                        <input type="radio" name="matematika" value="4" required> 4
                        <input type="radio" name="matematika" value="5" class="ms-3"> 5
                        <input type="radio" name="matematika" value="6" class="ms-3"> 6
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label">5. Huruf apakah yang mengawali kata APEL?</label>
                    <div>
                        <input type="radio" name="huruf" value="A" required> A
                        <input type="radio" name="huruf" value="B" class="ms-3"> B
                        <input type="radio" name="huruf" value="C" class="ms-3"> C
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">6. Apa yang harus dilakukan sebelum makan?</label>
                    <div>
                        <input type="radio" name="sebelum_makan" value="Mencuci tangan" required> Mencuci tangan
                        <br>
                        <input type="radio" name="sebelum_makan" value="Bermain"> Bermain
                        <br>
                        <input type="radio" name="sebelum_makan" value="Tidur"> Tidur
                    </div>
                </div>

                <hr>

                <h5 class="text-primary mb-3">B. Pertanyaan Orang Tua/Wali</h5>

                <div class="mb-3">
                    <label class="form-label">1. Mengapa Bapak/Ibu memilih SDI Plus Nusantara?</label>
                    <textarea name="alasan" class="form-control" rows="3" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">2. Apa harapan Bapak/Ibu terhadap pendidikan anak di sekolah ini?</label>
                    <textarea name="harapan" class="form-control" rows="3" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">3. Kemampuan atau karakter apa yang ingin dikembangkan pada anak?</label>
                    <textarea name="karakter" class="form-control" rows="3" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">4. Bagaimana cara Bapak/Ibu mendukung kegiatan belajar anak di rumah?</label>
                    <textarea name="dukungan" class="form-control" rows="3" required></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">5. Apa kelebihan atau potensi yang dimiliki anak?</label>
                    <textarea name="kelebihan" class="form-control" rows="3" required></textarea>
                </div>

                <div class="mb-4">
                    <label class="form-label">6. Apakah Bapak/Ibu bersedia bekerja sama dengan pihak sekolah dalam mendukung perkembangan anak?</label>
                    <div>
                        <input type="radio" name="kerja_sama" value="Bersedia" required> Bersedia
                        <input type="radio" name="kerja_sama" value="Masih mempertimbangkan" class="ms-3"> Masih mempertimbangkan
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100">
                    Kirim Jawaban
                </button>

            </form>

        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
