<?php
session_start();
include '../config/koneksi.php';

define('MAX_ATTEMPTS', 3);
define('LOCKOUT_MINUTES', 5); // dalam menit — lebih mudah dibaca

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    $_SESSION['login_error']   = true;
    $_SESSION['error_message'] = "Username dan password tidak boleh kosong!";
    header("Location: login.php");
    exit;
}

// ─────────────────────────────────────────
// CARI USER + HITUNG SISA LOCKOUT PAKAI MYSQL
// sehingga tidak ada masalah timezone PHP vs DB
// ─────────────────────────────────────────
$stmt = mysqli_prepare($koneksi, "
    SELECT *,
        TIMESTAMPDIFF(SECOND, last_attempt, NOW()) AS elapsed_seconds
    FROM users 
    WHERE username = ? 
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "s", $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data   = mysqli_fetch_assoc($result);

// ─────────────────────────────────────────
// CEK LOCKOUT
// ─────────────────────────────────────────
if ($data) {
    $attempts       = (int) $data['login_attempts'];
    $elapsed_sec    = (int) $data['elapsed_seconds']; // dihitung MySQL, bukan PHP
    $lockout_sec    = LOCKOUT_MINUTES * 60;
    $remaining      = $lockout_sec - $elapsed_sec;

    if ($attempts >= MAX_ATTEMPTS && $data['last_attempt'] !== null && $remaining > 0) {
        $menit  = floor($remaining / 60);
        $detik  = $remaining % 60;
        $durasi = $menit > 0
            ? "{$menit} menit {$detik} detik"
            : "{$detik} detik";

        $_SESSION['login_error']    = true;
        $_SESSION['error_message']  = "Akun terkunci. Coba lagi dalam {$durasi}.";
        $_SESSION['is_locked']      = true;
        $_SESSION['remaining_time'] = $remaining;
        header("Location: login.php");
        exit;
    }

    // Lockout sudah habis — reset
    if ($attempts >= MAX_ATTEMPTS && $remaining <= 0) {
        $reset = mysqli_prepare($koneksi,
            "UPDATE users SET login_attempts = 0, last_attempt = NULL WHERE id = ?"
        );
        mysqli_stmt_bind_param($reset, "i", $data['id']);
        mysqli_stmt_execute($reset);

        $data['login_attempts'] = 0;
        $data['last_attempt']   = null;
    }
}

// ─────────────────────────────────────────
// PROSES AUTENTIKASI
// ─────────────────────────────────────────
if ($data && password_verify($password, $data['password'])) {

    // ✅ BERHASIL — reset counter
    $reset = mysqli_prepare($koneksi,
        "UPDATE users SET login_attempts = 0, last_attempt = NULL WHERE id = ?"
    );
    mysqli_stmt_bind_param($reset, "i", $data['id']);
    mysqli_stmt_execute($reset);

    $_SESSION['id']   = $data['id'];
    $_SESSION['nama'] = $data['nama'];
    $_SESSION['role'] = $data['role'];

    $_SESSION['login_success'] = true;
    $_SESSION['login_message'] = "Login berhasil! Selamat datang, " . $data['nama'];

    header("Location: " . ($data['role'] === 'admin'
        ? "../admin/dashboard.php"
        : "../user/dashboard.php"));
    exit;

} else {

    // ❌ GAGAL
    if ($data) {
        $new_attempts  = (int)$data['login_attempts'] + 1;
        $attempts_left = MAX_ATTEMPTS - $new_attempts;

        $update = mysqli_prepare($koneksi,
            "UPDATE users SET login_attempts = ?, last_attempt = NOW() WHERE id = ?"
        );
        mysqli_stmt_bind_param($update, "ii", $new_attempts, $data['id']);
        mysqli_stmt_execute($update);

        if ($new_attempts >= MAX_ATTEMPTS) {
            $_SESSION['login_error']    = true;
            $_SESSION['error_message']  = "Terlalu banyak percobaan login. Akun Anda terkunci selama " . LOCKOUT_MINUTES . " menit.";
            $_SESSION['is_locked']      = true;
            $_SESSION['remaining_time'] = LOCKOUT_MINUTES * 60;
        } else {
            $sisa_pesan = $attempts_left === 1
                ? "Sisa 1 percobaan sebelum akun terkunci!"
                : "Sisa {$attempts_left} percobaan lagi.";

            $_SESSION['login_error']   = true;
            $_SESSION['error_message'] = "Password yang Anda masukkan salah! {$sisa_pesan}";
        }

    } else {
        $_SESSION['login_error']   = true;
        $_SESSION['error_message'] = "Username atau password salah!";
    }

    header("Location: login.php");
    exit;
}
?>