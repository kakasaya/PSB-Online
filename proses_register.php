<?php
session_start();
require 'config.php';

$nama_lengkap = $_POST['nama'];
$email = $_POST['username'];
$password = $_POST['password'];

$query = "INSERT INTO users (nama_lengkap, email, password, role) VALUES ('$nama_lengkap', '$email', '" . password_hash($password, PASSWORD_DEFAULT) . "', 'siswa')";
$result = mysqli_query($koneksi, $query);

if ($result) {
    header("Location: login.php?pesan='Data berhasil disimpan. Silakan masuk ke akun Anda.'");
    exit();
} else {
    header("Location: register.php?error=1");
    exit();
}
