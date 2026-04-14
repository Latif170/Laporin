<?php
session_start();
include '../config/koneksi.php';

/* proteksi admin */
if (
    empty($_SESSION['id']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../auth/login.php");
    exit;
}

/* =====================
   TAMBAH USER
===================== */
if(isset($_POST['tambah'])){

    $username = mysqli_real_escape_string($koneksi,$_POST['username']);
    $nama     = mysqli_real_escape_string($koneksi,$_POST['nama']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $role = 'user'; // WAJIB ADA

    mysqli_query($koneksi,"
        INSERT INTO users (username,password,nama,role)
        VALUES ('$username','$password','$nama','$role')
    ");

    header("Location: kelola_user.php");
    exit;
}


/* =====================
   UPDATE USER
===================== */
if(isset($_POST['update'])){

    $id       = $_POST['id'];
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $role     = isset($_POST['role']) ? mysqli_real_escape_string($koneksi, $_POST['role']) : 'user'; // FIX: default fallback

    if(!empty($_POST['password'])){
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

        mysqli_query($koneksi,"
            UPDATE users SET
            username='$username',
            nama='$nama',
            password='$password',
            role='$role'
            WHERE id='$id'
        "); // FIX: role='$role' bukan $role = 'user';
    } else {
        mysqli_query($koneksi,"
            UPDATE users SET
            username='$username',
            nama='$nama',
            role='$role'
            WHERE id='$id'
        "); // FIX: role='$role' bukan $role = 'user';
    }

    header("Location: kelola_user.php");
    exit;
}


/* =====================
   HAPUS USER
===================== */
if(isset($_GET['hapus'])){
    $id = $_GET['hapus'];

    mysqli_query($koneksi,"DELETE FROM users WHERE id='$id'");

    header("Location: kelola_user.php");
    exit;
}


/* =====================
   DATA EDIT
===================== */
$dataEdit = null;
if(isset($_GET['edit'])){
    $id = $_GET['edit'];
    $q  = mysqli_query($koneksi,"SELECT * FROM users WHERE id='$id'");
    $dataEdit = mysqli_fetch_assoc($q);
}

/* Ambil foto profil admin */
$user_id = $_SESSION['id'];
$qFoto = mysqli_query($koneksi, "SELECT foto FROM users WHERE id='$user_id'");

if ($qFoto && mysqli_num_rows($qFoto) > 0) {
    $dataFoto = mysqli_fetch_assoc($qFoto);
    $fotoUser = $dataFoto['foto'];
} else {
    $fotoUser = null;
}

// Set admin name with fallback
$adminName = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'Administrator';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporin - Admin - Kelola User</title>

    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1.0, user-scalable=no">

    <link rel="shortcut icon" href="../assets/images/logo-primary.png" type="image/x-icon">
    <link rel="icon" href="../assets/images/logo-primary.png" type="image/x-icon">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        ::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #555;
        }

        /* Sidebar active state */
        .sidebar-menu li.active a {
            background: #0f766e;
            color: white;
        }

        /* Mobile menu toggle */
        .mobile-menu-open {
            transform: translateX(0);
        }

        .mobile-menu-closed {
            transform: translateX(-100%);
        }

        /* filter form style */
        .form-input {
            transition: all 0.2s ease;
        }
        .form-input:focus {
            ring: 2px solid #0f766e;
            border-color: #0f766e;
        }
    </style>
</head>

<body class="bg-gray-50">

<!-- Mobile Menu Overlay -->
<div id="menuOverlay" class="hidden fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden"></div>

<div class="flex h-screen overflow-hidden">

    <!-- Panggil Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden">

        <!-- Top Header -->
        <header class="bg-white shadow-sm z-10">
            <div class="flex items-center justify-between px-4 lg:px-8 py-4">

                <!-- Mobile Menu Button & Title -->
                <div class="flex items-center space-x-4">
                    <button id="menuToggle" class="lg:hidden text-gray-600 hover:text-gray-900">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
                    <div class="hidden lg:block">
                        <h1 class="text-2xl font-bold text-gray-800">Kelola User</h1>
                        <p class="text-sm text-gray-600">Selamat datang, Admin <?= htmlspecialchars($adminName); ?></p>
                    </div>
                </div>

                <!-- User Profile -->
                <div class="flex items-center space-x-3">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($adminName); ?></p>
                        <p class="text-xs text-gray-500">Administrator</p>
                    </div>
                    <div class="relative">
                        <button id="profileBtn" class="flex items-center space-x-2 focus:outline-none">
                            <?php if ($fotoUser && file_exists("../uploads/" . $fotoUser)): ?>
                                <img src="../uploads/<?= htmlspecialchars($fotoUser) ?>"
                                     alt="User"
                                     class="w-10 h-10 rounded-full border-2 border-teal-500 object-cover">
                            <?php else: ?>
                                <img src="../assets/images/avatar-1.png"
                                     alt="User"
                                     class="w-10 h-10 rounded-full border-2 border-teal-500 object-cover">
                            <?php endif; ?>
                            <i class="fas fa-chevron-down text-gray-600 text-xs hidden sm:block"></i>
                        </button>

                        <!-- Dropdown Menu -->
                        <div id="profileDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-2 z-20">
                            <a href="profil.php"
                               class="flex items-center space-x-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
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

            <!-- Mobile Title -->
            <div class="lg:hidden px-4 pb-4">
                <h1 class="text-xl font-bold text-gray-800">Kelola User</h1>
                <p class="text-sm text-gray-600">Selamat datang, Admin <?= htmlspecialchars($adminName); ?></p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
            <div class="px-4 lg:px-8 py-6">

                <!-- ===================== FORM TAMBAH / EDIT USER ===================== -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">

                    <!-- Card Header -->
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-<?= $dataEdit ? 'user-edit' : 'user-plus' ?> mr-2 text-teal-600"></i>
                            <?= $dataEdit ? 'Edit User' : 'Tambah User' ?>
                        </h2>
                        <?php if($dataEdit): ?>
                            <a href="kelola_user.php"
                               class="inline-flex items-center px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-medium rounded-lg transition-colors duration-200">
                                <i class="fas fa-times mr-1"></i> Batal Edit
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- Form Body -->
                    <div class="p-6">
                        <form method="post">

                            <?php if($dataEdit): ?>
                                <input type="hidden" name="id" value="<?= $dataEdit['id'] ?>">
                            <?php endif; ?>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        <i class="fas fa-at text-gray-400 mr-1"></i> Username
                                    </label>
                                    <input type="text" name="username" required
                                           placeholder="Masukkan username"
                                           value="<?= htmlspecialchars($dataEdit['username'] ?? '') ?>"
                                           class="form-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        <i class="fas fa-user text-gray-400 mr-1"></i> Nama Lengkap
                                    </label>
                                    <input type="text" name="nama" required
                                           placeholder="Masukkan nama lengkap"
                                           value="<?= htmlspecialchars($dataEdit['nama'] ?? '') ?>"
                                           class="form-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">
                                        <i class="fas fa-lock text-gray-400 mr-1"></i> Password
                                    </label>
                                    <input type="password" name="password"
                                           placeholder="<?= $dataEdit ? 'Kosongkan jika tidak diubah' : 'Masukkan password' ?>"
                                           class="form-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                                </div>

                               

                            </div>

                            <div class="mt-5 pt-4 border-t border-gray-100 flex items-center gap-3">
                                <?php if($dataEdit): ?>
                                    <button name="update"
                                            class="inline-flex items-center gap-2 bg-teal-600 hover:bg-teal-700 text-white px-5 py-2 rounded-lg text-sm font-medium transition duration-200">
                                        <i class="fas fa-save"></i> Update User
                                    </button>
                                    <a href="kelola_user.php"
                                       class="inline-flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 px-5 py-2 rounded-lg text-sm font-medium transition duration-200">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                <?php else: ?>
                                    <button name="tambah"
                                            class="inline-flex items-center gap-2 bg-teal-600 hover:bg-teal-700 text-white px-5 py-2 rounded-lg text-sm font-medium transition duration-200">
                                        <i class="fas fa-plus"></i> Tambah User
                                    </button>
                                <?php endif; ?>
                            </div>

                        </form>
                    </div>
                </div>


                <!-- ===================== TABEL DATA USER ===================== -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">

                    <!-- Card Header -->
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">
                                <i class="fas fa-users mr-2 text-teal-600"></i>
                                Data User
                            </h2>
                            <?php
                           $qCount = mysqli_query($koneksi, "SELECT COUNT(*) AS jml FROM users WHERE role='user'");
                            $jumlahUser = mysqli_fetch_assoc($qCount)['jml'];
                            ?>
                            <p class="text-sm text-gray-600 mt-1">Total <?= $jumlahUser ?> user terdaftar</p>
                        </div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-teal-100 text-teal-800">
                            <i class="fas fa-database mr-1"></i>
                            <?= $jumlahUser ?> Data
                        </span>
                    </div>

                    <!-- Table - Desktop View -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">NO</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">USERNAME</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">NAMA</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">ROLE</th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php
                                $no = 1;
                                $q = mysqli_query($koneksi, "SELECT * FROM users WHERE role='user' ORDER BY id DESC");

                                if (mysqli_num_rows($q) === 0):
                                ?>
                                    <tr>
                                        <td colspan="5" class="px-6 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center text-gray-400">
                                                <i class="fas fa-users text-4xl mb-3"></i>
                                                <p class="text-lg font-medium">Belum ada user terdaftar</p>
                                                <p class="text-sm">Tambahkan user baru menggunakan form di atas</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                else:
                                    while ($d = mysqli_fetch_assoc($q)):
                                ?>
                                    <tr class="hover:bg-gray-50 transition-colors duration-150">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center text-gray-700 font-semibold text-sm">
                                                <?= $no++ ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900 font-medium">
                                            <div class="flex items-center gap-2">
                                                <i class="fas fa-at text-gray-400 text-xs"></i>
                                                <?= htmlspecialchars($d['username']) ?>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <?= htmlspecialchars($d['nama']) ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?php
                                            $warnaRole = $d['role'] === 'admin'
                                                ? 'bg-purple-100 text-purple-700'
                                                : 'bg-blue-100 text-blue-700';
                                            $iconRole = $d['role'] === 'admin' ? 'fa-user-shield' : 'fa-user';
                                            ?>
                                            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $warnaRole ?>">
                                                <i class="fas <?= $iconRole ?> mr-1"></i>
                                                <?= ucfirst(htmlspecialchars($d['role'])) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <a href="?edit=<?= $d['id'] ?>"
                                                   class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-medium rounded-lg transition-colors duration-200">
                                                    <i class="fas fa-edit mr-1"></i> Edit
                                                </a>
                                                <a href="?hapus=<?= $d['id'] ?>"
                                                   onclick="return confirmHapus(<?= $d['id'] ?>); return false;"
                                                   class="inline-flex items-center px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-medium rounded-lg transition-colors duration-200">
                                                    <i class="fas fa-trash mr-1"></i> Hapus
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                    endwhile;
                                endif;
                                ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="md:hidden divide-y divide-gray-200">
                        <?php
                        mysqli_data_seek($q, 0);
                        $noMobile = 1;

                        if (mysqli_num_rows($q) === 0):
                        ?>
                            <div class="p-8 text-center">
                                <i class="fas fa-users text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Belum ada user terdaftar</p>
                            </div>
                        <?php
                        else:
                            while ($d = mysqli_fetch_assoc($q)):
                                $warnaRoleMobile = $d['role'] === 'admin'
                                    ? 'bg-purple-100 text-purple-700'
                                    : 'bg-blue-100 text-blue-700';
                        ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors duration-150">
                                <div class="flex justify-between items-start mb-3">
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center space-x-2">
                                                <span class="inline-flex items-center justify-center w-6 h-6 bg-gray-100 text-gray-700 text-xs font-semibold rounded-full">
                                                    <?= $noMobile++ ?>
                                                </span>
                                                <span class="text-sm font-semibold text-gray-900">
                                                    <?= htmlspecialchars($d['nama']) ?>
                                                </span>
                                            </div>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium <?= $warnaRoleMobile ?>">
                                                <?= ucfirst(htmlspecialchars($d['role'])) ?>
                                            </span>
                                        </div>
                                        <p class="text-sm text-gray-600">
                                            <i class="fas fa-at text-gray-400 mr-1"></i>
                                            <?= htmlspecialchars($d['username']) ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex justify-end gap-2">
                                    <a href="?edit=<?= $d['id'] ?>"
                                       class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-medium rounded-lg">
                                        <i class="fas fa-edit mr-1"></i> Edit
                                    </a>
                                    <a href="?hapus=<?= $d['id'] ?>"
                                       onclick="return confirmHapus(<?= $d['id'] ?>); return false;"
                                       class="inline-flex items-center px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-medium rounded-lg">
                                        <i class="fas fa-trash mr-1"></i> Hapus
                                    </a>
                                </div>
                            </div>
                        <?php
                            endwhile;
                        endif;
                        ?>
                    </div>

                </div>

            </div>
        </main>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/script.js"></script>

<script>


// Confirm Hapus
function confirmHapus(id) {
    Swal.fire({
        title: 'Yakin ingin menghapus?',
        text: 'Data user ini akan dihapus secara permanen.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
        confirmButtonText: '<i class="fas fa-trash"></i> Ya, Hapus',
        cancelButtonText: '<i class="fas fa-times"></i> Batal',
        reverseButtons: true,
        focusCancel: true,
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = '?hapus=' + id;
        }
    });
    return false;
}

// Confirm Logout
function confirmLogout() {
    Swal.fire({
        title: 'Yakin ingin logout?',
        text: 'Anda akan keluar dari sesi admin.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#00897B',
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