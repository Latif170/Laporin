<?php
session_start();

/* anti cache keras (agar tombol back tidak memunculkan halaman ini) */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

/* kunci akses halaman admin */
if (
    empty($_SESSION['id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

include '../config/koneksi.php';

/* =======================
   CEK FLASH MESSAGE LOGIN
======================= */
$login_success = isset($_SESSION['login_success']) ? $_SESSION['login_success'] : false;
$login_message = isset($_SESSION['login_message']) ? $_SESSION['login_message'] : '';

// Hapus flash message setelah dibaca
unset($_SESSION['login_success']);
unset($_SESSION['login_message']);

/* =======================
   DATA STATISTIK
======================= */
$qTotal   = mysqli_query($koneksi,"SELECT COUNT(*) AS jml FROM pengaduan");
$total    = mysqli_fetch_assoc($qTotal)['jml'];

$qBaru    = mysqli_query($koneksi,"SELECT COUNT(*) AS jml FROM pengaduan WHERE status='baru'");
$baru     = mysqli_fetch_assoc($qBaru)['jml'];

$qProses  = mysqli_query($koneksi,"SELECT COUNT(*) AS jml FROM pengaduan WHERE status='diproses'");
$proses   = mysqli_fetch_assoc($qProses)['jml'];

$qSelesai = mysqli_query($koneksi,"SELECT COUNT(*) AS jml FROM pengaduan WHERE status='selesai'");
$selesai  = mysqli_fetch_assoc($qSelesai)['jml'];


/* =======================
   LIST LAPORAN BARU
   (HANYA STATUS BARU)
======================= */
$qLaporanBaru = mysqli_query($koneksi,"
    SELECT
        p.id,
        p.judul,
        p.kategori,
        p.tanggal_pengaduan,
        u.nama
    FROM pengaduan p
    JOIN users u ON p.user_id = u.id
    WHERE p.status = 'baru'
    ORDER BY p.tanggal_pengaduan DESC
    LIMIT 5
");

/* ambil foto profil admin */
$user_id = $_SESSION['id'];
$qFoto = mysqli_query($koneksi, "SELECT foto FROM users WHERE id='$user_id'");

if ($qFoto && mysqli_num_rows($qFoto) > 0) {
    $dataFoto = mysqli_fetch_assoc($qFoto);
    $fotoUser = $dataFoto['foto'];
} else {
    $fotoUser = null; // Default jika tidak ada foto
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
   <title>Laporin - Admin Dashboard</title>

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
   
   <!-- SweetAlert2 CSS -->
   <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
   
   <style>
      body {
         font-family: 'Inter', sans-serif;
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
                  <h1 class="text-2xl font-bold text-gray-800">Dashboard Admin</h1>
                  <p class="text-sm text-gray-600">Selamat datang, Admin <?= htmlspecialchars($_SESSION['nama']); ?></p>
               </div>
            </div>

            <!-- User Profile -->
            <div class="flex items-center space-x-3">
               <div class="text-right hidden sm:block">
                  <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($_SESSION['nama']); ?></p>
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
         
         <!-- Mobile Title -->
         <div class="lg:hidden px-4 pb-4">
            <h1 class="text-xl font-bold text-gray-800">Dashboard Admin</h1>
            <p class="text-sm text-gray-600">Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?></p>
         </div>
      </header>

      <!-- Main Content Area -->
      <main class="flex-1 overflow-y-auto bg-gray-50">
         <div class="px-4 lg:px-8 py-6">

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-6 mb-6">
               
               <!-- Card 1: Total Pengaduan -->
               <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-orange-500 hover:shadow-lg transition-shadow duration-300">
                  <div class="flex items-center justify-between mb-4">
                     <div class="flex-1">
                        <p class="text-sm text-gray-600 font-medium mb-1">Total Pengaduan</p>
                        <h3 class="text-3xl font-bold text-gray-800"><?= $total; ?></h3>
                     </div>
                     <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clipboard-list text-orange-500 text-xl"></i>
                     </div>
                  </div>
                  <div class="flex items-center space-x-2">
                     <span class="px-2 py-1 bg-orange-100 text-orange-700 text-xs font-semibold rounded">Data</span>
                     <span class="text-sm text-gray-600">keseluruhan</span>
                  </div>
               </div>

               <!-- Card 2: Pengaduan Baru -->
               <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-blue-500 hover:shadow-lg transition-shadow duration-300">
                  <div class="flex items-center justify-between mb-4">
                     <div class="flex-1">
                        <p class="text-sm text-gray-600 font-medium mb-1">Menunggu</p>
                        <h3 class="text-3xl font-bold text-gray-800"><?= $baru; ?></h3>
                     </div>
                     <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-bell text-blue-500 text-xl"></i>
                     </div>
                  </div>
                  <div class="flex items-center space-x-2">
                     <span class="px-2 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded">Status</span>
                     <span class="text-sm text-gray-600">baru</span>
                  </div>
               </div>

               <!-- Card 3: Diproses -->
               <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-green-500 hover:shadow-lg transition-shadow duration-300">
                  <div class="flex items-center justify-between mb-4">
                     <div class="flex-1">
                        <p class="text-sm text-gray-600 font-medium mb-1">Diproses</p>
                        <h3 class="text-3xl font-bold text-gray-800"><?= $proses; ?></h3>
                     </div>
                     <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-sync-alt text-green-500 text-xl"></i>
                     </div>
                  </div>
                  <div class="flex items-center space-x-2">
                     <span class="px-2 py-1 bg-green-100 text-green-700 text-xs font-semibold rounded">Status</span>
                     <span class="text-sm text-gray-600">diproses</span>
                  </div>
               </div>

               <!-- Card 4: Selesai -->
               <div class="bg-white rounded-xl shadow-md p-6 border-l-4 border-red-500 hover:shadow-lg transition-shadow duration-300">
                  <div class="flex items-center justify-between mb-4">
                     <div class="flex-1">
                        <p class="text-sm text-gray-600 font-medium mb-1">Selesai</p>
                        <h3 class="text-3xl font-bold text-gray-800"><?= $selesai; ?></h3>
                     </div>
                     <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-check-circle text-red-500 text-xl"></i>
                     </div>
                  </div>
                  <div class="flex items-center space-x-2">
                     <span class="px-2 py-1 bg-red-100 text-red-700 text-xs font-semibold rounded">Status</span>
                     <span class="text-sm text-gray-600">selesai</span>
                  </div>
               </div>

            </div>

            <!-- Laporan Baru Masuk Card -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
               
               <!-- Card Header -->
               <div class="px-6 py-4 border-b border-gray-200">
                  <div class="flex justify-between items-center">
                     <h2 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-exclamation-circle mr-2 text-teal-600"></i>
                        Laporan Baru Masuk
                     </h2>
                     <a href="kelola_laporan.php" class="text-sm text-teal-600 hover:text-teal-800 font-medium transition-colors duration-200">
                        <i class="fas fa-list mr-1"></i>
                        Lihat semua
                     </a>
                  </div>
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
                              PELAPOR
                           </th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                              JUDUL
                           </th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                              KATEGORI
                           </th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                              TANGGAL
                           </th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                              AKSI
                           </th>
                        </tr>
                     </thead>
                     <tbody class="bg-white divide-y divide-gray-200">
                        <?php if(mysqli_num_rows($qLaporanBaru) > 0): ?>
                           <?php $no=1; mysqli_data_seek($qLaporanBaru, 0); while($r=mysqli_fetch_assoc($qLaporanBaru)): ?>
                           <tr class="hover:bg-gray-50 transition-colors duration-150">
                              <td class="px-6 py-4 whitespace-nowrap">
                                 <div class="flex items-center">
                                    <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center text-gray-700 font-semibold">
                                       <?= $no++; ?>
                                    </div>
                                 </div>
                              </td>
                              <td class="px-6 py-4 text-sm text-gray-900">
                                 <?= htmlspecialchars($r['nama']); ?>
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

                              <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                 <?= date('d/m/Y H:i',strtotime($r['tanggal_pengaduan'])); ?>
                              </td>
                              <td class="px-6 py-4 whitespace-nowrap">
                                 <div class="flex items-center space-x-2">
                                    <a href="kelola_laporan.php?id=<?= $r['id']; ?>"
                                       class="inline-flex items-center px-3 py-1.5 bg-teal-50 hover:bg-teal-100 text-teal-600 text-xs font-medium rounded-lg transition-colors duration-200"
                                       title="Detail">
                                       <i class="fas fa-eye mr-1"></i>
                                       Detail
                                    </a>
                                 </div>
                              </td>
                           </tr>
                           <?php endwhile; ?>
                        <?php else: ?>
                           <tr>
                              <td colspan="5" class="px-6 py-12 text-center">
                                 <div class="flex flex-col items-center justify-center text-gray-400">
                                    <i class="fas fa-inbox text-4xl mb-3"></i>
                                    <p class="text-lg font-medium">Tidak ada laporan baru</p>
                                    <p class="text-sm">Belum ada pengaduan baru yang masuk</p>
                                 </div>
                              </td>
                           </tr>
                        <?php endif; ?>
                     </tbody>
                  </table>
               </div>

               <!-- Mobile Card View -->
               <div class="md:hidden divide-y divide-gray-200">
                  <?php if(mysqli_num_rows($qLaporanBaru) > 0): ?>
                     <?php $no=1; mysqli_data_seek($qLaporanBaru, 0); while($r=mysqli_fetch_assoc($qLaporanBaru)): ?>
                     <div class="p-4 hover:bg-gray-50 transition-colors duration-150">
                        <div class="flex justify-between items-start mb-3">
                           <div class="flex-1">
                              <div class="flex items-center justify-between mb-2">
                                 <div class="flex items-center space-x-2">
                                    <span class="inline-flex items-center justify-center w-6 h-6 bg-gray-100 text-gray-700 text-xs font-semibold rounded-full">
                                       <?= $no++; ?>
                                    </span>
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                       Baru
                                    </span>
                                 </div>
                                 <span class="text-xs text-gray-500">
                                    <?= date('d/m/Y', strtotime($r['tanggal_pengaduan'])); ?>
                                 </span>
                              </div>
                              <h3 class="text-sm font-semibold text-gray-900 mb-1"><?= htmlspecialchars($r['judul']); ?></h3>
                              <p class="text-sm text-gray-600 mb-1">
                                 <i class="fas fa-user text-gray-400 mr-1"></i>
                                 <?= htmlspecialchars($r['nama']); ?>
                              </p>
                              <p class="text-xs text-gray-500 mb-2">
                                 <i class="far fa-clock text-gray-400 mr-1"></i>
                                 <?= date('H:i', strtotime($r['tanggal_pengaduan'])); ?>
                              </p>
                           </div>
                        </div>
                        <div class="flex justify-end">
                           <a href="kelola_laporan.php?id=<?= $r['id']; ?>"
                              class="inline-flex items-center px-3 py-1.5 bg-teal-50 hover:bg-teal-100 text-teal-600 text-xs font-medium rounded-lg">
                              <i class="fas fa-eye mr-1"></i> Detail
                           </a>
                        </div>
                     </div>
                     <?php endwhile; ?>
                  <?php else: ?>
                     <div class="p-8 text-center">
                        <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500 font-medium">Tidak ada laporan baru</p>
                        <p class="text-sm text-gray-400 mt-1">Belum ada pengaduan baru yang masuk</p>
                     </div>
                  <?php endif; ?>
               </div>

               <!-- Card Footer -->
               <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                  <p class="text-xs text-gray-500 flex items-center">
                     <i class="fas fa-info-circle mr-2 text-gray-400"></i>
                     * Laporan "baru" akan muncul di sini
                  </p>
               </div>

            </div>

         </div>
      </main>

   </div>

</div>

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/script.js"></script>

<!-- SweetAlert Toast untuk Notifikasi Login Berhasil -->
<?php if ($login_success): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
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

    Toast.fire({
        icon: 'success',
        title: 'Login Berhasil!',
        text: '<?php echo addslashes($login_message); ?>',
        background: '#ffffff',
    });
});
</script>
<?php endif; ?>

<!-- TAMBAHAN: Confirm Logout -->
<script>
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