<?php
session_start();

/* anti cache keras */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

include '../config/koneksi.php';

/* =======================
   PERBAIKAN: proteksi login untuk ADMIN
   ======================= */
if (
    empty($_SESSION['id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    session_unset();
    session_destroy();    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['id'];

/* =========================
   AMBIL DATA ADMIN
========================= */
$q = mysqli_query($koneksi, "SELECT * FROM users WHERE id='$user_id'");
$user = mysqli_fetch_assoc($q);

// Cek apakah data user ditemukan
if (!$user) {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

/* =========================
   UPDATE PROFIL
========================= */
if (isset($_POST['update'])) {

    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $password_baru = $_POST['password_baru'];
    $konfirmasi    = $_POST['konfirmasi'];

    $foto = $user['foto'];

    /* ================= FOTO ================= */
    if (!empty($_FILES['foto']['name'])) {

        $ext   = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allow = ['jpg', 'jpeg', 'png', 'webp'];

        if (in_array($ext, $allow)) {

            $namaFile = uniqid() . '.' . $ext;

            if (!is_dir("../uploads")) {
                mkdir("../uploads", 0777, true);
            }

            if (move_uploaded_file($_FILES['foto']['tmp_name'], "../uploads/" . $namaFile)) {
                /* hapus foto lama */
                if ($user['foto'] && file_exists("../uploads/" . $user['foto'])) {
                    unlink("../uploads/" . $user['foto']);
                }
                $foto = $namaFile;
            }
        }
    }

    /* ================= PASSWORD ================= */
    if (!empty($password_baru)) {

        if ($password_baru !== $konfirmasi) {
            $_SESSION['error_message'] = "Konfirmasi password tidak cocok!";
            header("Location: profil.php?status=passerror");
            exit;
        }

        $hash = password_hash($password_baru, PASSWORD_DEFAULT);

        $update = mysqli_query($koneksi, "
            UPDATE users SET 
            nama='$nama',
            password='$hash',
            foto='$foto'
            WHERE id='$user_id'
        ");

        if ($update) {
            $_SESSION['nama'] = $nama;
            $_SESSION['success_message'] = "Profil berhasil diperbarui!";
            header("Location: profil.php?status=success");
            exit;
        } else {
            $_SESSION['error_message'] = "Gagal memperbarui profil: " . mysqli_error($koneksi);
            header("Location: profil.php?status=error");
            exit;
        }

    } else {

        /* tanpa ubah password */
        $update = mysqli_query($koneksi, "
            UPDATE users SET 
            nama='$nama',
            foto='$foto'
            WHERE id='$user_id'
        ");

        if ($update) {
            $_SESSION['nama'] = $nama;
            $_SESSION['success_message'] = "Profil berhasil diperbarui!";
            header("Location: profil.php?status=success");
            exit;
        } else {
            $_SESSION['error_message'] = "Gagal memperbarui profil: " . mysqli_error($koneksi);
            header("Location: profil.php?status=error");
            exit;
        }
    }
}

// Ambil pesan status dari session
$success_message = isset($_SESSION['success_message']) ? $_SESSION['success_message'] : '';
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';

// Hapus pesan setelah dibaca
unset($_SESSION['success_message']);
unset($_SESSION['error_message']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <title>Laporin - Edit Profil</title>

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1.0, user-scalable=no">

    <link rel="shortcut icon" href="../assets/images/logo-primary.png" type="image/x-icon">
    <link rel="icon"          href="../assets/images/logo-primary.png" type="image/x-icon">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        body { font-family: 'Inter', sans-serif; }

        ::-webkit-scrollbar       { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #888; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: #555; }

        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #0f766e;
            box-shadow: 0 0 0 2px rgba(15,118,110,.2);
        }

        .readonly-field {
            width: 100%;
            padding: .625rem 1rem;
            background: #f9fafb;
            border: 1px solid #d1d5db;
            border-radius: .5rem;
            color: #374151;
        }

        /* Avatar preview */
        #avatarPreview { transition: transform .3s; }
        #avatarPreview:hover { transform: scale(1.05); }
    </style>
</head>

<body class="bg-gray-50">

<!-- Mobile Overlay -->
<div id="menuOverlay" class="hidden fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden"></div>

<div class="flex h-screen overflow-hidden">

    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">

        <!-- Top Header -->
        <header class="bg-white shadow-sm z-10">
            <div class="flex items-center justify-between px-4 lg:px-8 py-4">

                <div class="flex items-center space-x-4">
                    <button id="menuToggle" class="lg:hidden text-gray-600 hover:text-gray-900">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div class="hidden lg:block">
                        <h1 class="text-2xl font-bold text-gray-800">Edit Profil</h1>
                        <p class="text-sm text-gray-600">Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?></p>
                    </div>
                </div>

                <div class="flex items-center space-x-3">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($_SESSION['nama']); ?></p>
                        <p class="text-xs text-gray-500">User</p>
                    </div>
                    <div class="relative">
                        <button id="profileBtn" class="flex items-center space-x-2 focus:outline-none">
                            <?php if ($user['foto']): ?>
                                <img src="../uploads/<?= htmlspecialchars($user['foto']) ?>"
                                     alt="User"
                                     class="w-10 h-10 rounded-full border-2 border-teal-500 object-cover">
                            <?php else: ?>
                                <img src="../assets/images/avatar-1.png"
                                     alt="User"
                                     class="w-10 h-10 rounded-full border-2 border-teal-500">
                            <?php endif; ?>
                            <i class="fas fa-chevron-down text-gray-600 text-xs hidden sm:block"></i>
                        </button>
                        <!-- Dropdown -->
                        <div id="profileDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-2">
                            <a href="profil.php"
                               class="flex items-center space-x-2 px-4 py-2 text-sm text-teal-700 bg-teal-50 font-medium cursor-pointer">
                                <i class="fas fa-user"></i>
                                <span>Profil</span>
                            </a>
                            <a href="#" onclick="confirmLogout()"
                               class="flex items-center space-x-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Mobile title -->
            <div class="lg:hidden px-4 pb-4">
                <h1 class="text-xl font-bold text-gray-800">Edit Profil</h1>
                <p class="text-sm text-gray-600">Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?></p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
            <div class="px-4 lg:px-8 py-6 max-w-3xl mx-auto w-full">

                <div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">

                    <!-- Card Header -->
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-user-edit mr-2 text-teal-600"></i>
                            Form Edit Profil
                        </h2>
                        <p class="text-sm text-gray-600 mt-1">Perbarui informasi akun Anda</p>
                    </div>

                    <!-- Card Body -->
                    <div class="p-6">
                        <form method="post" enctype="multipart/form-data" id="formProfil" class="space-y-6">

                            <!-- FOTO PROFIL -->
                            <div class="flex flex-col items-center gap-4 sm:flex-row sm:items-start">
                                <div class="shrink-0">
                                    <?php if ($user['foto']): ?>
                                        <img id="avatarPreview"
                                             src="../uploads/<?= htmlspecialchars($user['foto']) ?>"
                                             alt="Foto Profil"
                                             class="w-24 h-24 rounded-full object-cover border-4 border-teal-200 shadow">
                                    <?php else: ?>
                                        <img id="avatarPreview"
                                             src="../assets/images/avatar-1.png"
                                             alt="Foto Profil"
                                             class="w-24 h-24 rounded-full object-cover border-4 border-teal-200 shadow">
                                    <?php endif; ?>
                                </div>
                                <div class="flex-1 w-full">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        <i class="fas fa-camera text-gray-400 mr-1"></i>
                                        Foto Profil
                                    </label>
                                    <input type="file" name="foto" id="foto"
                                           accept=".jpg,.jpeg,.png,.webp"
                                           onchange="previewAvatar(this)"
                                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-600 focus:border-teal-600 transition-colors duration-200 text-sm">
                                    <p class="text-xs text-gray-500 mt-1">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Format: JPG, JPEG, PNG, WEBP. Maksimal 2MB
                                    </p>
                                </div>
                            </div>

                            <hr class="border-gray-200">

                            <!-- USERNAME (readonly) -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-user text-gray-400 mr-1"></i>
                                    Username
                                </label>
                                <input type="text"
                                       value="<?= htmlspecialchars($user['username']) ?>"
                                       readonly
                                       class="readonly-field">
                                <p class="text-xs text-gray-400 mt-1">Username tidak dapat diubah.</p>
                            </div>

                            <!-- NAMA -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-id-card text-gray-400 mr-1"></i>
                                    Nama Lengkap <span class="text-red-500">*</span>
                                </label>
                                <input type="text" name="nama" required
                                       value="<?= htmlspecialchars($user['nama']) ?>"
                                       class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200"
                                       placeholder="Masukkan nama lengkap">
                            </div>

                            <hr class="border-gray-200">

                            <p class="text-sm text-gray-500 flex items-center gap-1">
                                <i class="fas fa-lock text-gray-400"></i>
                                Kosongkan kolom password jika tidak ingin menggantinya.
                            </p>

                            <!-- PASSWORD BARU -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-key text-gray-400 mr-1"></i>
                                    Password Baru
                                </label>
                                <div class="relative">
                                    <input type="password" name="password_baru" id="password_baru"
                                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200 pr-12"
                                           placeholder="Masukkan password baru">
                                    <button type="button" onclick="togglePassword('password_baru','eye1')"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-teal-600">
                                        <i id="eye1" class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- KONFIRMASI PASSWORD -->
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-key text-gray-400 mr-1"></i>
                                    Konfirmasi Password
                                </label>
                                <div class="relative">
                                    <input type="password" name="konfirmasi" id="konfirmasi"
                                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200 pr-12"
                                           placeholder="Ulangi password baru">
                                    <button type="button" onclick="togglePassword('konfirmasi','eye2')"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-teal-600">
                                        <i id="eye2" class="fas fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- TOMBOL -->
                            <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                                <a href="dashboard.php"
                                   class="inline-flex items-center px-5 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium rounded-lg transition-colors duration-200">
                                    <i class="fas fa-times mr-2"></i>
                                    Batal
                                </a>
                                <button type="button" onclick="konfirmasiSimpan()"
                                        class="inline-flex items-center px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                                    <i class="fas fa-save mr-2"></i>
                                    Simpan Perubahan
                                </button>
                            </div>

                        </form>
                    </div>
                </div>

            </div>
        </main>

    </div>
</div>

<script src="../assets/js/script.js"></script>

<script>
/* =====================================================
   SWEETALERT2 - Toast Helper
===================================================== */
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer);
        toast.addEventListener('mouseleave', Swal.resumeTimer);
    }
});

/* =====================================================
   TOAST berdasarkan query param ?status=
===================================================== */
(function () {
    const params = new URLSearchParams(window.location.search);
    const status = params.get('status');

    if (status === 'success') {
        Toast.fire({ icon: 'success', title: 'Profil berhasil diperbarui!' });
    } else if (status === 'passerror') {
        Swal.fire({
            icon: 'error',
            title: 'Password Tidak Cocok',
            text: 'Konfirmasi password tidak sama dengan password baru.',
            confirmButtonColor: '#0f766e'
        });
    }

    if (status) {
        const url = new URL(window.location.href);
        url.searchParams.delete('status');
        window.history.replaceState({}, document.title, url.toString());
    }
})();

/* =====================================================
   KONFIRMASI SIMPAN
===================================================== */
function konfirmasiSimpan() {
    const form  = document.getElementById('formProfil');
    if (!form.checkValidity()) { form.reportValidity(); return; }

    const pass  = document.getElementById('password_baru').value;
    const konf  = document.getElementById('konfirmasi').value;

    if (pass && pass !== konf) {
        Swal.fire({
            icon: 'error',
            title: 'Password Tidak Cocok',
            text: 'Konfirmasi password tidak sama dengan password baru.',
            confirmButtonColor: '#0f766e'
        });
        return;
    }

    Swal.fire({
        title: 'Simpan Perubahan?',
        text: 'Data profil Anda akan diperbarui.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0f766e',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-save mr-1"></i> Ya, Simpan!',
        cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            const input   = document.createElement('input');
            input.type    = 'hidden';
            input.name    = 'update';
            input.value   = '1';
            form.appendChild(input);
            form.submit();
        }
    });
}

/* =====================================================
   TOGGLE VISIBILITY PASSWORD
===================================================== */
function togglePassword(fieldId, iconId) {
    const field = document.getElementById(fieldId);
    const icon  = document.getElementById(iconId);
    if (field.type === 'password') {
        field.type  = 'text';
        icon.className = 'fas fa-eye-slash';
    } else {
        field.type  = 'password';
        icon.className = 'fas fa-eye';
    }
}

/* =====================================================
   PREVIEW AVATAR
===================================================== */
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = (e) => {
            document.getElementById('avatarPreview').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

/* =====================================================
   CONFIRM LOGOUT
===================================================== */
function confirmLogout() {
    Swal.fire({
        title: 'Yakin ingin logout?',
        text: 'Anda akan keluar dari sesi user.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#0f766e',
        cancelButtonColor: '#ef4444',
        confirmButtonText: '<i class="fas fa-sign-out-alt"></i> Ya, Logout',
        cancelButtonText: '<i class="fas fa-times"></i> Batal',
        reverseButtons: true,
        focusCancel: true,
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '../auth/logout.php';
        }
    });
}
</script>

</body>
</html>