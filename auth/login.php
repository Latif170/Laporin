<?php
session_start();

/* kalau sudah login, langsung arahkan ke dashboard */
if (isset($_SESSION['id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: ../admin/dashboard.php");
        exit;
    }
}

// Ambil pesan error/success dari session
$login_error = isset($_SESSION['login_error']) ? $_SESSION['login_error'] : false;
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';
$login_success = isset($_SESSION['login_success']) ? $_SESSION['login_success'] : false;
$success_message = isset($_SESSION['login_message']) ? $_SESSION['login_message'] : '';

// Hapus session messages setelah dibaca
unset($_SESSION['login_error']);
unset($_SESSION['error_message']);
unset($_SESSION['login_success']);
unset($_SESSION['login_message']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1.0, user-scalable=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>

    <link rel="shortcut icon" href="../assets/images/logo-primary.png" type="image/x-icon">
    <link rel="icon" href="../assets/images/logo-primaty.png" type="image/x-icon">

    <link href="https://fonts.googleapis.com/css?family=Ubuntu:400,500,700" rel="stylesheet">

    <link href="../assets/css/font-awesome.min.css" rel="stylesheet" type="text/css">
    <link rel="stylesheet" type="text/css" href="../assets/icon/icofont/css/icofont.css">
    <link rel="stylesheet" type="text/css" href="../assets/plugins/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="../assets/plugins/Waves/waves.min.css">
    <link rel="stylesheet" type="text/css" href="../assets/css/main.css">
    <link rel="stylesheet" type="text/css" href="../assets/css/responsive.css">
    <link rel="stylesheet" type="text/css" href="../assets/css/color/color-1.min.css" id="color"/>
    
    <!-- SweetAlert2 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<style>
.common-img-bg {
    background-image: url("../assets/images/login_bg.png") !important;
    background-position: center center !important;
    background-repeat: no-repeat !important;
    background-size: cover !important;
    min-height: 100vh;
}

/* WARNA UTAMA */
:root {
    --teal-600: #00897B;
}

.bg-primary {
    background-color: var(--teal-600) !important;
}

.txt-primary,
.text-primary {
    color: var(--teal-600) !important;
}

.btn-primary {
    background-color: var(--teal-600) !important;
    border-color: var(--teal-600) !important;
}

.btn-primary:hover,
.btn-primary:focus,
.btn-primary:active {
    background-color: #00796B !important;
    border-color: #00796B !important;
}

a {
    color: var(--teal-600);
}
a:hover {
    color: #00695C;
}

.checkbox-primary input:checked + .checkbox,
.waves-effect.waves-light .waves-ripple {
    background-color: var(--teal-600) !important;
}

.md-input-wrapper input:focus ~ label {
    color: var(--teal-600) !important;
}
.md-input-wrapper input:focus {
    border-bottom-color: var(--teal-600) !important;
}

/* Custom styling untuk Toast SweetAlert */
.swal2-popup.swal2-toast {
    border-radius: 0.75rem !important;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
    padding: 0.75rem 1rem !important;
}

.swal2-popup.swal2-toast .swal2-title {
    font-size: 0.95rem !important;
    font-weight: 600 !important;
    margin: 0 !important;
    color: #1f2937 !important;
}

.swal2-popup.swal2-toast .swal2-html-container {
    font-size: 0.85rem !important;
    margin: 0.25rem 0 0 0 !important;
    color: #4b5563 !important;
}

.swal2-popup.swal2-toast .swal2-timer-progress-bar {
    background-color: #00897B !important;
    height: 3px !important;
}

.swal2-popup.swal2-toast .swal2-icon {
    margin-right: 0.75rem !important;
    width: 1.8em !important;
    height: 1.8em !important;
}

.swal2-popup.swal2-toast .swal2-icon .swal2-icon-content {
    font-size: 1.2em !important;
}

/* Loading animation tetap di tengah */
.swal2-popup:not(.swal2-toast) {
    border-radius: 1rem !important;
}
</style>

</head>

<body>

<section class="login p-fixed d-flex text-center bg-primary common-img-bg">

    <div class="container-fluid">
        <div class="row">

            <div class="col-sm-12">
                <div class="login-card card-block">

                    <form action="login_proses.php" method="POST" class="md-float-material" id="loginForm">

                        <div class="text-center">
                            <img src="../assets/images/logo-secondary.png" alt="logo">
                        </div>
                        <div class="row">

                            <!-- USERNAME -->
                            <div class="col-md-12">
                                <div class="md-input-wrapper">
                                    <input
                                        type="text"
                                        name="username"
                                        class="md-form-control"
                                        required
                                        id="username"
                                    >
                                    <label>Username</label>
                                </div>
                            </div>

                            <!-- PASSWORD -->
                            <div class="col-md-12">
                                <div class="md-input-wrapper">
                                    <input
                                        type="password"
                                        name="password"
                                        class="md-form-control"
                                        required
                                        id="password"
                                    >
                                    <label>Password</label>
                                </div>
                            </div>

                        </div>

                        <div class="row">
                            <div class="col-xs-10 offset-xs-1">
                                <button
                                    type="submit"
                                    class="btn btn-primary btn-md btn-block waves-effect text-center m-b-20">
                                    LOGIN
                                </button>
                            </div>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

</section>

<script src="../assets/plugins/jquery/dist/jquery.min.js"></script>
<script src="../assets/plugins/jquery-ui/jquery-ui.min.js"></script>
<script src="../assets/plugins/tether/dist/js/tether.min.js"></script>
<script src="../assets/plugins/bootstrap/js/bootstrap.min.js"></script>
<script src="../assets/plugins/Waves/waves.min.js"></script>
<script type="text/javascript" src="../assets/pages/elements.js"></script>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // Buat Toast mixin untuk konsistensi
    const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
            toast.addEventListener('mouseenter', Swal.stopTimer)
            toast.addEventListener('mouseleave', Swal.resumeTimer)
        }
    });

    // Cek apakah ada error login - tampilkan sebagai toast
    <?php if ($login_error): ?>
    Toast.fire({
        icon: 'error',
        title: 'Login Gagal',
        text: '<?php echo addslashes($error_message); ?>',
        background: '#ffffff',
    });
    <?php endif; ?>
    
    // Cek apakah ada success login - tampilkan sebagai toast
    <?php if ($login_success): ?>
    Toast.fire({
        icon: 'success',
        title: 'Login Berhasil!',
        text: '<?php echo addslashes($success_message); ?>',
        background: '#ffffff',
        timer: 2000
    }).then(() => {
        // Redirect setelah toast selesai
        setTimeout(function() {
            window.location.href = '<?php echo ($_SESSION['role'] == "admin") ? "../admin/dashboard.php" : "../user/dashboard.php"; ?>';
        }, 500);
    });
    <?php endif; ?>
    
    // Animasi loading saat submit form (tetap di tengah)
    $('#loginForm').on('submit', function() {
        Swal.fire({
            title: 'Sedang Login...',
            text: 'Mohon tunggu sebentar',
            allowOutsideClick: false,
            allowEscapeKey: false,
            allowEnterKey: false,
            showConfirmButton: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
    });
});
</script>

<!-- Optional: Tambahkan animasi CSS untuk SweetAlert -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>

</body>
</html>