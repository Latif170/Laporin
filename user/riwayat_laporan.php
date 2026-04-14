<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (
    empty($_SESSION['id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'user'
) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

include '../config/koneksi.php';

$user_id = $_SESSION['id'];

/* ================= USER ================= */
$qUser = mysqli_query($koneksi,"SELECT username,nama FROM users WHERE id='$user_id'");
$dataUser = mysqli_fetch_assoc($qUser);

/* ================= DETAIL ================= */
$modeDetail=false;
$dataDetail=null;
$qTanggapan=null;

if(isset($_GET['id'])){

    $id=intval($_GET['id']);

    $qDetail=mysqli_query($koneksi,"
        SELECT p.*,s.nama_sarana,s.lokasi
        FROM pengaduan p
        JOIN sarana s ON p.sarana_id=s.id
        WHERE p.id='$id'
        AND p.user_id='$user_id'
        AND p.status='selesai'
        LIMIT 1
    ");

    if(mysqli_num_rows($qDetail)>0){
        $modeDetail=true;
        $dataDetail=mysqli_fetch_assoc($qDetail);

        $qTanggapan=mysqli_query($koneksi,"
            SELECT t.isi_tanggapan,t.tanggal_tanggapan,u.nama AS nama_admin
            FROM tanggapan t
            JOIN users u ON t.admin_id=u.id
            WHERE t.pengaduan_id='".$dataDetail['id']."'
            ORDER BY t.tanggal_tanggapan DESC
        ");
    }else{
        header("Location: riwayat_laporan.php");
        exit;
    }
}

/* ================= LIST ================= */
$qList=mysqli_query($koneksi,"
    SELECT p.id,p.judul,p.kategori,p.tanggal_pengaduan,
           s.nama_sarana,s.lokasi
    FROM pengaduan p
    JOIN sarana s ON p.sarana_id=s.id
    WHERE p.user_id='$user_id'
    AND p.status='selesai'
    ORDER BY p.tanggal_pengaduan DESC
");

/* ambil foto profil user */
$qFoto = mysqli_query($koneksi, "SELECT foto FROM users WHERE id='$user_id'");
$dataFoto = mysqli_fetch_assoc($qFoto);
$fotoUser = $dataFoto['foto'];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <title>Laporin - Riwayat Laporan Selesai</title>
    
    <meta charset="utf-8">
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
        
        /* Status badges */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .status-baru {
            background-color: #dbeafe;
            color: #1e40af;
        }
        
        .status-diproses {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-selesai {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        /* Category badges */
        .kategori-urgent {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .kategori-penting {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .kategori-normal {
            background-color: #f3f4f6;
            color: #374151;
        }
        
        /* Form focus styles */
        input:focus, select:focus, textarea:focus {
            outline: none;
            ring: 2px;
            ring-color: #0f766e;
            border-color: #0f766e;
        }
        
        /* Read-only fields */
        .readonly-field {
            @apply w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700;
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
                        <h1 class="text-2xl font-bold text-gray-800">
                            <?= $modeDetail ? 'Detail Riwayat' : 'Riwayat Laporan Selesai' ?>
                        </h1>
                        <p class="text-sm text-gray-600">Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?></p>
                    </div>
                </div>

                <!-- User Profile -->
                <div class="flex items-center space-x-3">
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($_SESSION['nama']); ?></p>
                        <p class="text-xs text-gray-500">User</p>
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
    <div id="profileDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-2">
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
                <h1 class="text-xl font-bold text-gray-800">
                    <?= $modeDetail ? 'Detail Riwayat' : 'Riwayat Laporan Selesai' ?>
                </h1>
                <p class="text-sm text-gray-600">Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?></p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
            <div class="px-4 lg:px-8 py-6">

                <?php if(!$modeDetail): ?>

                <!-- ===================== LIST VIEW ===================== -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    
                    <!-- Card Header -->
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">
                                <i class="fas fa-history mr-2 text-teal-600"></i>
                                Riwayat Laporan Selesai
                            </h2>
                            <?php
                            $qCount = mysqli_query($koneksi,"SELECT COUNT(*) AS jml FROM pengaduan WHERE user_id='$user_id' AND status='selesai'");
                            $jumlah = mysqli_fetch_assoc($qCount)['jml'];
                            ?>
                            <p class="text-sm text-gray-600 mt-1">Total <?= htmlspecialchars($jumlah); ?> laporan yang sudah selesai</p>
                        </div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-teal-100 text-teal-800">
                            <i class="fas fa-database mr-1"></i>
                            <?= htmlspecialchars($jumlah); ?> Data
                        </span>
                    </div>   

                    <!-- Table - Desktop View -->
                    <div class="hidden md:block overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        NO
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        TANGGAL
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        FASILITAS
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        LOKASI
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        JUDUL
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        KATEGORI
                                    </th>
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                        AKSI
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php 
                                $no = 1; 
                                if (mysqli_num_rows($qList) === 0) {
                                ?>
                                    <tr>
                                        <td colspan="7" class="px-6 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center text-gray-400">
                                                <i class="fas fa-inbox text-4xl mb-3"></i>
                                                <p class="text-lg font-medium">Belum ada riwayat laporan</p>
                                                <p class="text-sm">Laporan yang sudah selesai akan muncul di sini</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                } else {
                                    while($r = mysqli_fetch_assoc($qList)): 
                                ?>
                                    <tr class="hover:bg-gray-50 transition-colors duration-150">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center text-gray-700 font-semibold">
                                                    <?= $no++; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            <?= date('d/m/Y H:i', strtotime($r['tanggal_pengaduan'])); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <?= htmlspecialchars($r['nama_sarana']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <?= htmlspecialchars($r['lokasi']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate">
                                            <?= htmlspecialchars($r['judul']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?php
                                            $warnaKategori =
                                                $r['kategori']=='urgent'  ? 'bg-red-100 text-red-700' :
                                                ($r['kategori']=='penting' ? 'bg-yellow-100 text-yellow-700' :
                                                                        'bg-gray-100 text-gray-700');
                                            ?>
                                            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $warnaKategori ?>">
                                                <?= htmlspecialchars($r['kategori']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <a href="riwayat_laporan.php?id=<?= $r['id'] ?>"
                                                   class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-medium rounded-lg transition-colors duration-200"
                                                   title="Detail">
                                                    <i class="fas fa-eye mr-1"></i>
                                                    Detail
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; } ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="md:hidden divide-y divide-gray-200">
                        <?php 
                        $no = 1;
                        mysqli_data_seek($qList, 0);
                        
                        if (mysqli_num_rows($qList) === 0) {
                        ?>
                            <div class="p-8 text-center">
                                <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Belum ada riwayat laporan</p>
                            </div>
                        <?php
                        } else {
                            while($r = mysqli_fetch_assoc($qList)):
                        ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors duration-150">
                                <div class="flex justify-between items-start mb-3">
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center space-x-2">
                                                <span class="inline-flex items-center justify-center w-6 h-6 bg-gray-100 text-gray-700 text-xs font-semibold rounded-full">
                                                    <?= $no++; ?>
                                                </span>
                                            </div>
                                            <span class="text-xs text-gray-500">
                                                <?= date('d/m/Y', strtotime($r['tanggal_pengaduan'])); ?>
                                            </span>
                                        </div>
                                        <h3 class="text-sm font-semibold text-gray-900 mb-1"><?= htmlspecialchars($r['judul']); ?></h3>
                                        <p class="text-sm text-gray-600 mb-1">
                                            <i class="fas fa-building text-gray-400 mr-1"></i>
                                            <?= htmlspecialchars($r['nama_sarana']); ?>
                                        </p>
                                        <p class="text-xs text-gray-500 mb-2">
                                            <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                                            <?= htmlspecialchars($r['lokasi']); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <a href="riwayat_laporan.php?id=<?= $r['id'] ?>"
                                       class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-medium rounded-lg">
                                        <i class="fas fa-eye mr-1"></i> Detail
                                    </a>
                                </div>
                            </div>
                        <?php 
                            endwhile;
                        }
                        ?>
                    </div>

                <?php else: ?>

                <!-- ===================== DETAIL VIEW ===================== -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    
                    <!-- Card Header -->
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-file-alt mr-2 text-teal-600"></i>
                            Detail Riwayat Laporan
                            <span class="status-badge status-selesai ml-2">Selesai</span>
                        </h2>
                    </div>

                    <!-- Card Body -->
                    <div class="p-6 space-y-6">

                        <!-- Back Button -->
                        <div class="flex items-center mb-4">
                            <a href="riwayat_laporan.php"
                               class="inline-flex items-center text-sm text-teal-600 hover:text-teal-800 transition-colors duration-200">
                                <i class="fas fa-arrow-left mr-2"></i>
                                Kembali ke Riwayat Laporan
                            </a>
                        </div>

                        <!-- Informasi Pelapor -->
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-user text-gray-400 mr-1"></i>
                                    NISN
                                </label>
                                <div class="readonly-field">
                                    <?= htmlspecialchars($dataUser['username']) ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-id-card text-gray-400 mr-1"></i>
                                    Nama Lengkap
                                </label>
                                <div class="readonly-field">
                                    <?= htmlspecialchars($dataUser['nama']) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Informasi Pengaduan -->
                        <div class="grid md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-calendar-alt text-gray-400 mr-1"></i>
                                    Tanggal Pengaduan
                                </label>
                                <div class="readonly-field">
                                    <?= date('d/m/Y H:i', strtotime($dataDetail['tanggal_pengaduan'])) ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-building text-gray-400 mr-1"></i>
                                    Sarana
                                </label>
                                <div class="readonly-field">
                                    <?= htmlspecialchars($dataDetail['nama_sarana']) ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                                    Lokasi
                                </label>
                                <div class="readonly-field">
                                    <?= htmlspecialchars($dataDetail['lokasi']) ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-tag text-gray-400 mr-1"></i>
                                    Kategori
                                </label>
                                <div class="readonly-field">
                                    <?= htmlspecialchars($dataDetail['kategori']) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Judul Laporan -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-heading text-gray-400 mr-1"></i>
                                Judul Laporan
                            </label>
                            <div class="readonly-field">
                                <?= htmlspecialchars($dataDetail['judul']) ?>
                            </div>
                        </div>

                        <!-- Isi Laporan -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-file-alt text-gray-400 mr-1"></i>
                                Isi Laporan
                            </label>
                            <div class="readonly-field min-h-[100px] whitespace-pre-line">
                                <?= nl2br(htmlspecialchars($dataDetail['isi_laporan'])); ?>
                            </div>
                        </div>

                        <!-- Foto Bukti -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-camera text-gray-400 mr-1"></i>
                                Foto Bukti
                            </label>
                            <?php if(!empty($dataDetail['foto_bukti']) && file_exists("../uploads/".$dataDetail['foto_bukti'])): ?>
                                <div class="mt-2">
                                    <a target="_blank" href="../uploads/<?= $dataDetail['foto_bukti'] ?>" 
                                       class="inline-block">
                                        <img src="../uploads/<?= $dataDetail['foto_bukti'] ?>" 
                                             alt="Foto Bukti"
                                             class="w-64 h-48 object-cover border-2 border-gray-200 rounded-lg hover:border-teal-500 transition-colors duration-200">
                                    </a>
                                    <p class="text-xs text-gray-500 mt-2">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Klik gambar untuk melihat ukuran penuh
                                    </p>
                                </div>
                            <?php else: ?>
                                <div class="w-full px-4 py-3 bg-gray-50 border border-gray-300 rounded-lg text-gray-500 text-center">
                                    <i class="fas fa-image mr-2"></i>
                                    Tidak ada foto
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Tanggapan Admin -->
                        <div class="mt-8">
                            <div class="flex items-center mb-4">
                                <i class="fas fa-comments text-teal-600 text-lg mr-2"></i>
                                <h3 class="text-lg font-semibold text-gray-800">
                                    Tanggapan Admin
                                    <?php if(mysqli_num_rows($qTanggapan) > 0): ?>
                                    <span class="ml-2 bg-teal-100 text-teal-600 text-xs font-medium px-2 py-0.5 rounded-full">
                                        <?= mysqli_num_rows($qTanggapan) ?>
                                    </span>
                                    <?php endif; ?>
                                </h3>
                            </div>

                            <?php if(mysqli_num_rows($qTanggapan) > 0): ?>
                                <div class="space-y-4">
                                    <?php while($t = mysqli_fetch_assoc($qTanggapan)): ?>
                                    <div class="bg-gray-50 rounded-lg p-4 border-l-4 border-teal-500">
                                        <div class="flex items-start">
                                            <div class="flex-1">
                                                <div class="flex items-center justify-between mb-2">
                                                    <div class="flex items-center space-x-2">
                                                        <div class="w-8 h-8 bg-teal-100 rounded-full flex items-center justify-center text-teal-600">
                                                            <i class="fas fa-user-shield text-sm"></i>
                                                        </div>
                                                        <div>
                                                            <h4 class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($t['nama_admin']) ?></h4>
                                                            <p class="text-xs text-gray-500"><?= date('d F Y H:i', strtotime($t['tanggal_tanggapan'])) ?></p>
                                                        </div>
                                                    </div>
                                                </div>
                                                <p class="text-sm text-gray-700 whitespace-pre-line ml-10"><?= nl2br(htmlspecialchars($t['isi_tanggapan'])) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-8 bg-gray-50 rounded-lg">
                                    <i class="fas fa-comment-dots text-4xl text-gray-300 mb-3"></i>
                                    <p class="text-gray-500">Tidak ada tanggapan dari admin</p>
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>

                <?php endif; ?>

            </div>
        </main>

    </div>

</div>

<!-- ========== EXTERNAL JAVASCRIPT ========== -->
 <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../assets/js/script.js"></script>

    <!-- TAMBAHAN: Confirm Logout -->
<script>
function confirmLogout() {
    Swal.fire({
        title: 'Yakin ingin logout?',
        text: 'Anda akan keluar dari sesi user.',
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