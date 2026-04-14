<?php
session_start();

/* anti cache keras */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

/* proteksi admin */
if(
    empty($_SESSION['id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
){
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

include '../config/koneksi.php';

$admin_id = $_SESSION['id'];

/* ===========================
   MODE DETAIL
=========================== */
$modeDetail = false; 
$dataDetail = null;
$qTanggapan = null;

/* ===========================
   SELESAIKAN LAPORAN
=========================== */
if(isset($_POST['selesaikan_laporan'])){

    $id_pengaduan = intval($_POST['id_pengaduan']);

    mysqli_query($koneksi,"
        UPDATE pengaduan 
        SET status='selesai'
        WHERE id='$id_pengaduan'
    ");

    header("Location: kelola_laporan.php?status=selesai");
    exit;
}


if(isset($_POST['kirim_tanggapan'])){

    $id_pengaduan = intval($_POST['id_pengaduan']);
    $status       = $_POST['status'];
    $isi          = trim($_POST['isi_tanggapan']);

    if($isi != ''){
        mysqli_query($koneksi,"
            INSERT INTO tanggapan
            (pengaduan_id, admin_id, isi_tanggapan)
            VALUES
            ('$id_pengaduan','$admin_id',
            '".mysqli_real_escape_string($koneksi,$isi)."')
        ");
    }

    mysqli_query($koneksi,"
        UPDATE pengaduan
        SET status='".mysqli_real_escape_string($koneksi,$status)."'
        WHERE id='$id_pengaduan'
    ");

    header("Location: kelola_laporan.php?id=".$id_pengaduan."&status=tanggapan");
    exit;
}

/* buka detail */
if(isset($_GET['id'])){

    $id = intval($_GET['id']);

    $qDetail = mysqli_query($koneksi,"
        SELECT
            p.*,
            u.nama   AS nama_user,
            u.username,
            s.nama_sarana,
            s.lokasi
        FROM pengaduan p
        JOIN users u   ON p.user_id = u.id
        JOIN sarana s ON p.sarana_id = s.id
        WHERE p.id='$id'
        LIMIT 1
    ");

    if(mysqli_num_rows($qDetail)>0){

        $modeDetail = true;
        $dataDetail = mysqli_fetch_assoc($qDetail);

        $qTanggapan = mysqli_query($koneksi,"
            SELECT
                t.*,
                u.nama AS nama_admin
            FROM tanggapan t
            JOIN users u ON t.admin_id = u.id
            WHERE t.pengaduan_id='$id'
            ORDER BY t.tanggal_tanggapan DESC
        ");

    }else{
        header("Location: kelola_laporan.php");
        exit;
    }
}

/* ===========================
   MODE LIST
=========================== */
$qList = mysqli_query($koneksi,"
    SELECT
        p.id,
        p.judul,
        p.kategori,
        p.status,
        p.tanggal_pengaduan,
        s.nama_sarana,
        s.lokasi,
        u.nama AS nama_user
    FROM pengaduan p
    JOIN sarana s ON p.sarana_id = s.id
    JOIN users u  ON p.user_id = u.id
    WHERE p.status != 'selesai'
    ORDER BY p.tanggal_pengaduan DESC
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
   <title>Laporin - Admin - <?= $modeDetail ? 'Detail Laporan' : 'Kelola Laporan' ?></title>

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

   <!-- SweetAlert2 -->
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
   
   <style>
      body {
         font-family: 'Inter', sans-serif;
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
                  <h1 class="text-2xl font-bold text-gray-800"><?= $modeDetail ? 'Detail Laporan' : 'Kelola Laporan' ?></h1>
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
            <h1 class="text-xl font-bold text-gray-800"><?= $modeDetail ? 'Detail Laporan' : 'Kelola Laporan' ?></h1>
            <p class="text-sm text-gray-600">Selamat datang, Admin <?= htmlspecialchars($_SESSION['nama']); ?></p>
         </div>
      </header>

      <!-- Main Content Area -->
      <main class="flex-1 overflow-y-auto bg-gray-50">
         <div class="px-4 lg:px-8 py-6">

            <?php if(!$modeDetail): ?>

            <!-- ===================== TABEL ===================== -->

            <div class="bg-white rounded-xl shadow-md overflow-hidden">
               
               <!-- Card Header -->
               <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                  <div>
                     <h2 class="text-xl font-bold text-gray-800">
                        <i class="fas fa-list mr-2 text-teal-600"></i>
                        Data Laporan
                     </h2>
                     <?php
                        $qCount = mysqli_query($koneksi,"SELECT COUNT(*) AS jml FROM sarana");
                        $jumlah = mysqli_fetch_assoc($qCount)['jml'];
                     ?>
                     <p class="text-sm text-gray-600 mt-1">Total <?= htmlspecialchars($jumlah); ?> data Laporan</p>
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
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">NO</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">TANGGAL</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">PELAPOR</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">SARANA</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">LOKASI</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">JUDUL</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">KATEGORI</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">STATUS</th>
                           <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">AKSI</th>
                        </tr>
                     </thead>
                     <tbody class="bg-white divide-y divide-gray-200">
                        <?php 
                        $no = 1; 
                        if (mysqli_num_rows($qList) === 0) {
                        ?>
                           <tr>
                              <td colspan="9" class="px-6 py-12 text-center">
                                 <div class="flex flex-col items-center justify-center text-gray-400">
                                    <i class="fas fa-inbox text-4xl mb-3"></i>
                                    <p class="text-lg font-medium">Belum ada laporan</p>
                                    <p class="text-sm">Belum ada pengaduan yang masuk</p>
                                 </div>
                              </td>
                           </tr>
                        <?php
                        } else {
                           mysqli_data_seek($qList, 0);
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
                                 <?= htmlspecialchars($r['nama_user']); ?>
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
                                 <?php if($r['status']=='baru'): ?>
                                    <span class="status-badge status-baru">baru</span>
                                 <?php elseif($r['status']=='diproses'): ?>
                                    <span class="status-badge status-diproses">diproses</span>
                                 <?php else: ?>
                                    <span class="status-badge status-selesai">selesai</span>
                                 <?php endif; ?>
                              </td>
                              <td class="px-6 py-4 whitespace-nowrap">
                                 <div class="flex items-center space-x-2">
                                    <a href="kelola_laporan.php?id=<?= $r['id'] ?>"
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
                        <p class="text-gray-500">Belum ada laporan</p>
                     </div>
                  <?php
                  } else {
                     mysqli_data_seek($qList, 0);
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
                                    <?php if($r['status']=='baru'): ?>
                                       <span class="status-badge status-baru text-xs">baru</span>
                                    <?php elseif($r['status']=='diproses'): ?>
                                       <span class="status-badge status-diproses text-xs">diproses</span>
                                    <?php else: ?>
                                       <span class="status-badge status-selesai text-xs">selesai</span>
                                    <?php endif; ?>
                                 </div>
                                 <span class="text-xs text-gray-500">
                                    <?= date('d/m/Y', strtotime($r['tanggal_pengaduan'])); ?>
                                 </span>
                              </div>
                              <h3 class="text-sm font-semibold text-gray-900 mb-1"><?= htmlspecialchars($r['judul']); ?></h3>
                              <p class="text-sm text-gray-600 mb-1">
                                 <i class="fas fa-user text-gray-400 mr-1"></i>
                                 <?= htmlspecialchars($r['nama_user']); ?>
                              </p>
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
                           <a href="kelola_laporan.php?id=<?= $r['id'] ?>"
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
            </div>

            <?php else: ?>

            <!-- ===================== DETAIL ===================== -->

            <div class="bg-white rounded-xl shadow-md overflow-hidden">
               
               <!-- Card Header -->
               <div class="px-6 py-4 border-b border-gray-200">
                  <h2 class="text-xl font-bold text-gray-800">
                     <i class="fas fa-file-alt mr-2 text-teal-600"></i>
                     Detail Laporan
                     <?php if($dataDetail['status']=='baru'): ?>
                        <span class="status-badge status-baru ml-2">Baru</span>
                     <?php elseif($dataDetail['status']=='diproses'): ?>
                        <span class="status-badge status-diproses ml-2">Diproses</span>
                     <?php else: ?>
                        <span class="status-badge status-selesai ml-2">Selesai</span>
                     <?php endif; ?>
                  </h2>
               </div>

               <!-- Card Body -->
               <div class="p-6 space-y-6">

                  <!-- Back Button -->
                  <div class="flex items-center mb-4">
                     <a href="kelola_laporan.php"
                        class="inline-flex items-center text-sm text-blue-600 hover:text-blue-800 transition-colors duration-200">
                        <i class="fas fa-arrow-left mr-2"></i>
                        Kembali ke Daftar Laporan
                     </a>
                  </div>

                  <!-- IDENTITAS PELAPOR -->
                  <div class="grid md:grid-cols-2 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-user text-gray-400 mr-1"></i>
                           Nama Pelapor
                        </label>
                        <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                           <?= htmlspecialchars($dataDetail['nama_user']) ?>
                        </div>
                     </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-id-card text-gray-400 mr-1"></i>
                           NISN / Username
                        </label>
                        <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                           <?= htmlspecialchars($dataDetail['username']) ?>
                        </div>
                     </div>
                  </div>

                  <!-- DATA -->
                  <div class="grid md:grid-cols-2 gap-4">
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-calendar-alt text-gray-400 mr-1"></i>
                           Tanggal Pengaduan
                        </label>
                        <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                           <?= date('d/m/Y H:i', strtotime($dataDetail['tanggal_pengaduan'])) ?>
                        </div>
                     </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-info-circle text-gray-400 mr-1"></i>
                           Status
                        </label>
                        <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                           <?= $dataDetail['status'] ?>
                        </div>
                     </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-building text-gray-400 mr-1"></i>
                           Sarana
                        </label>
                        <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                           <?= htmlspecialchars($dataDetail['nama_sarana']) ?>
                        </div>
                     </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                           Lokasi
                        </label>
                        <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                           <?= htmlspecialchars($dataDetail['lokasi']) ?>
                        </div>
                     </div>
                  </div>

                  <!-- JUDUL -->
                  <div>
                     <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-heading text-gray-400 mr-1"></i>
                        Judul Laporan
                     </label>
                     <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                        <?= htmlspecialchars($dataDetail['judul']) ?>
                     </div>
                  </div>

                  <!-- KATEGORI -->
                  <div>
                     <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-tag text-gray-400 mr-1"></i>
                        Kategori
                     </label>
                     <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                        <?= htmlspecialchars($dataDetail['kategori']) ?>
                     </div>
                  </div>

                  <!-- ISI LAPORAN -->
                  <div>
                     <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-file-alt text-gray-400 mr-1"></i>
                        Isi Laporan
                     </label>
                     <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                        <?= htmlspecialchars($dataDetail['isi_laporan']) ?>
                     </div>
                  </div>

                  <!-- FOTO BUKTI -->
                  <div>
                     <label class="block text-sm font-medium text-gray-700 mb-1">
                        <i class="fas fa-camera text-gray-400 mr-1"></i>
                        Foto Bukti
                     </label>
                     <?php if($dataDetail['foto_bukti'] && file_exists("../uploads/".$dataDetail['foto_bukti'])): ?>
                        <div class="mt-2">
                           <a target="_blank" href="../uploads/<?= $dataDetail['foto_bukti'] ?>" 
                              class="inline-block">
                              <img src="../uploads/<?= $dataDetail['foto_bukti'] ?>" 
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

                  <!-- ===================== FORM TANGGAPAN ===================== -->
                  <div class="border-l-4 border-blue-500 bg-blue-50 rounded-lg p-5">
                     <div class="flex items-center mb-4">
                        <i class="fas fa-edit text-blue-600 text-lg mr-2"></i>
                        <h3 class="font-semibold text-gray-800">Beri Tanggapan & Konfirmasi</h3>
                     </div>

                     <form method="post" id="formTanggapan" class="space-y-4">
                        <input type="hidden" name="id_pengaduan" value="<?= $dataDetail['id'] ?>">

                        <div>
                           <label class="block text-sm font-medium text-gray-700 mb-1">
                              <i class="fas fa-exchange-alt text-gray-400 mr-1"></i>
                              Ubah Status
                           </label>
                           <select name="status" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200" required>
                              <option value="baru" <?= $dataDetail['status']=='baru'?'selected':'' ?>>Baru</option>
                              <option value="diproses" <?= $dataDetail['status']=='diproses'?'selected':'' ?>>Diproses</option>
                           </select>
                        </div>

                        <div>
                           <label class="block text-sm font-medium text-gray-700 mb-1">
                              <i class="fas fa-comment-dots text-gray-400 mr-1"></i>
                              Isi Tanggapan
                           </label>
                           <textarea name="isi_tanggapan" rows="5"
                              class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200"
                              placeholder="Tulis tanggapan admin untuk pengaduan ini..."></textarea>
                        </div>

                        <div class="flex flex-wrap gap-3 pt-2">

                           <!-- Simpan Tanggapan -->
                           <button type="button" onclick="konfirmasiTanggapan()"
                              class="inline-flex items-center px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium rounded-lg">
                              <i class="fas fa-paper-plane mr-2"></i>
                              Simpan & Konfirmasi
                           </button>

                           <!-- Selesaikan Laporan -->
                           <?php if($dataDetail['status']!='selesai'): ?>
                           <button type="button" onclick="konfirmasiSelesai()"
                              class="inline-flex items-center px-5 py-2.5 bg-yellow-600 hover:bg-yellow-700 text-white text-sm font-medium rounded-lg">
                              <i class="fas fa-check mr-2"></i>
                              Selesaikan
                           </button>
                           <?php endif; ?>

                           <a href="kelola_laporan.php"
                              class="inline-flex items-center px-5 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium rounded-lg">
                              <i class="fas fa-times mr-2"></i>
                              Batal
                           </a>

                        </div>
                     </form>

                     <!-- Form tersembunyi khusus selesaikan laporan -->
                     <form method="post" id="formSelesai" class="hidden">
                        <input type="hidden" name="id_pengaduan" value="<?= $dataDetail['id'] ?>">
                        <button type="submit" name="selesaikan_laporan"></button>
                     </form>

                  </div>

               </div>
            </div>

            <?php endif; ?>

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

      if (status === 'tanggapan') {
         Toast.fire({
            icon: 'success',
            title: 'Tanggapan berhasil disimpan!'
         });
      } else if (status === 'selesai') {
         Toast.fire({
            icon: 'success',
            title: 'Laporan berhasil diselesaikan!'
         });
      }

      /* Bersihkan query param status dari URL tanpa reload */
      if (status === 'tanggapan' || status === 'selesai') {
         const url = new URL(window.location.href);
         url.searchParams.delete('status');
         window.history.replaceState({}, document.title, url.toString());
      }
   })();

   /* =====================================================
      KONFIRMASI SIMPAN TANGGAPAN
   ===================================================== */
   function konfirmasiTanggapan() {
      const isi    = document.querySelector('textarea[name="isi_tanggapan"]').value.trim();
      const status = document.querySelector('select[name="status"]').value;

      const labelStatus = status === 'diproses'
         ? '<span style="color:#065f46;font-weight:600;">Diproses</span>'
         : '<span style="color:#1e40af;font-weight:600;">Baru</span>';

      Swal.fire({
         title: 'Simpan Tanggapan?',
         html: `Status laporan akan diubah menjadi ${labelStatus}.`
               + (isi ? '' : '<br><span style="color:#b45309;font-size:0.85em;">Tanggapan tidak diisi, hanya status yang akan diperbarui.</span>'),
         icon: 'question',
         showCancelButton: true,
         confirmButtonColor: '#0f766e',
         cancelButtonColor: '#6b7280',
         confirmButtonText: '<i class="fas fa-paper-plane mr-1"></i> Ya, Simpan!',
         cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
         reverseButtons: true
      }).then((result) => {
         if (result.isConfirmed) {
            /* submit form tanggapan */
            const form = document.getElementById('formTanggapan');
            const input = document.createElement('input');
            input.type  = 'hidden';
            input.name  = 'kirim_tanggapan';
            input.value = '1';
            form.appendChild(input);
            form.submit();
         }
      });
   }

   /* =====================================================
      KONFIRMASI SELESAIKAN LAPORAN
   ===================================================== */
   function konfirmasiSelesai() {
      Swal.fire({
         title: 'Selesaikan Laporan?',
         text: 'Laporan akan ditandai selesai dan tidak bisa diproses lagi.',
         icon: 'warning',
         showCancelButton: true,
         confirmButtonColor: '#d97706',
         cancelButtonColor: '#6b7280',
         confirmButtonText: '<i class="fas fa-check mr-1"></i> Ya, Selesaikan!',
         cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
         reverseButtons: true
      }).then((result) => {
         if (result.isConfirmed) {
            document.getElementById('formSelesai').querySelector('button').click();
         }
      });
   }
</script>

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