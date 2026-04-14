<?php
include '../config/koneksi.php';

$nama     = $_POST['nama'];
$username = $_POST['username'];
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);
$role     = 'user';

$cek = mysqli_query($koneksi,
    "SELECT * FROM users WHERE username='$username'"
);

if (mysqli_num_rows($cek) > 0) {
    echo "Username sudah digunakan";
    exit;
}

$query = mysqli_query($koneksi, "
    INSERT INTO users (nama, username, password, role)
    VALUES ('$nama', '$username', '$password', '$role')
");

if ($query) {
    header("Location: login.php");
} else {
    echo "Gagal daftar";
}
