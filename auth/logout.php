<?php
session_start();

// Set flash message untuk logout
$_SESSION['logout_message'] = "Anda telah berhasil logout!";

/* kosongkan semua data session */
$_SESSION = [];
session_unset();

/* hapus cookie session */
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

/* hancurkan session */
session_destroy();

/* arahkan ke landing page dengan pesan logout */
header("Location: ../index.php?logout=success");
exit;
?>