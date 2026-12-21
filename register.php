<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-body-tertiary">
    <nav class="navbar navbar-expand-lg bg-white border-bottom">
        <div class="container">
            <a class="navbar-brand fw-bold text-primary" href="index.php">SDI Plus Nusantara</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNavigasi" aria-controls="menuNavigasi" aria-expanded="false" aria-label="Buka navigasi">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuNavigasi">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item"><a class="btn btn-primary btn-sm ms-lg-2" href="login.php" target="_blank">Login</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8 col-xl-7">
                <div class="text-center mb-4">
                    <span class="fw-bold text-bg-primary-subtle text-primary mb-3">Penerimaan Santri Baru</span>
                    <h1 class="h2 fw-bold">Formulir Pendaftaran</h1>
                    <p class="text-body-secondary">Lengkapi data berikut dan buat akun untuk melanjutkan proses pendaftaran.</p>
                </div>
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <form action="proses_register.php" method="post">
                            <h2 class="h5 mb-3">Buat akun data calon santri</h2>
                            <div class="mb-3">
                                <label for="nama" class="form-label">Nama lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" autocomplete="name" required>
                            </div>
                            <div class="mb-3">
                                <label for="username" class="form-label">Email</label>
                                <input type="email" class="form-control" id="username" name="username" autocomplete="username" required>
                                <div class="form-text">Simpan email ini untuk masuk kembali ke akun Anda.</div>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Kata sandi</label>
                                <input type="password" class="form-control" id="password" name="password" autocomplete="new-password" minlength="8" required>
                            </div>
                            <div class="mb-4">
                                <label for="konfirmasi_password" class="form-label">Konfirmasi kata sandi</label>
                                <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" autocomplete="new-password" minlength="8" required>
                                <div class="form-text mb-3">Gunakan minimal 8 karakter.</div>
                            </div>
                            <button type="submit" class="btn btn-primary w-100" alert="">Daftar</button>
                        </form>
                        <p class="text-center text-body-secondary mt-3">Sudah punya akun? <a href="login.php" class="text-decoration-none">Masuk di sini</a></p>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>