<?php
session_start();

/* =====================
   SECURITY
===================== */
if (
    empty($_SESSION['id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

include '../config/koneksi.php';

/* =====================
   CRUD
===================== */
if (isset($_POST['simpan'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_sarana']);
    $lokasi = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    $ket = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    $jenis = mysqli_real_escape_string($koneksi, $_POST['jenis']);

    mysqli_query($koneksi, "INSERT INTO sarana (nama_sarana,lokasi,keterangan,jenis)
    VALUES ('$nama','$lokasi','$ket','$jenis')");

    header("Location: ?status=tambah");
    exit;
}

if (isset($_POST['update'])) {
    $id = mysqli_real_escape_string($koneksi, $_POST['id']);
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama_sarana']);
    $lokasi = mysqli_real_escape_string($koneksi, $_POST['lokasi']);
    $ket = mysqli_real_escape_string($koneksi, $_POST['keterangan']);
    $jenis = mysqli_real_escape_string($koneksi, $_POST['jenis']);
    
    mysqli_query($koneksi, "UPDATE sarana SET 
    nama_sarana='$nama',
    lokasi='$lokasi',
    keterangan='$ket',
    jenis='$jenis'
    WHERE id='$id'");

    header("Location: ?status=update");
    exit;
}

if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus']);
    mysqli_query($koneksi, "DELETE FROM sarana WHERE id='$id'");
    header("Location: ?status=hapus");
    exit;
}

/* =====================
   FILTER + SEARCH + PAGINATION
===================== */
$filter = $_GET['filter'] ?? 'semua';
$search = $_GET['search'] ?? '';
$page   = $_GET['page'] ?? 1;

$limit = 5;
$start = ($page - 1) * $limit;

$where = "WHERE 1=1";

if ($filter == 'sarana') {
    $where .= " AND jenis='sarana'";
} elseif ($filter == 'prasarana') {
    $where .= " AND jenis='prasarana'";
}

if (!empty($search)) {
    $search = mysqli_real_escape_string($koneksi, $search);
    $where .= " AND (nama_sarana LIKE '%$search%' OR lokasi LIKE '%$search%')";
}

/* data */
$q = mysqli_query($koneksi, "SELECT * FROM sarana $where ORDER BY id DESC LIMIT $start,$limit");

/* total */
$qTotal = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM sarana $where");
$totalData = mysqli_fetch_assoc($qTotal)['total'];
$totalPage = ceil($totalData / $limit);

/* statistik */
$qStat = mysqli_query($koneksi, "
SELECT 
COUNT(*) as total,
SUM(jenis='sarana') as sarana,
SUM(jenis='prasarana') as prasarana
FROM sarana
");
$stat = mysqli_fetch_assoc($qStat);

/* ambil foto profil admin */
$user_id = $_SESSION['id'];
$qFoto = mysqli_query($koneksi, "SELECT foto FROM users WHERE id='$user_id'");

if ($qFoto && mysqli_num_rows($qFoto) > 0) {
    $dataFoto = mysqli_fetch_assoc($qFoto);
    $fotoUser = $dataFoto['foto'];
} else {
    $fotoUser = null;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
   <title>Laporin - Admin - Kelola Sarana & Prasarana</title>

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

   <!-- SweetAlert2 — HARUS di head, sebelum semua script lain -->
   <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
   
   <style>
      body { font-family: 'Inter', sans-serif; }
      .type-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; }
      .type-sarana { background-color: #dbeafe; color: #1e40af; }
      .type-prasarana { background-color: #d1fae5; color: #065f46; }
   </style>
</head>

<body class="bg-gray-50">

<!-- Mobile Menu Overlay -->
<div id="menuOverlay" class="hidden fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden"></div>

<div class="flex h-screen overflow-hidden">

   <?php include 'sidebar.php'; ?>

   <div class="flex-1 flex flex-col overflow-hidden">
      
      <header class="bg-white shadow-sm z-10">
         <div class="flex items-center justify-between px-4 lg:px-8 py-4">
            <div class="flex items-center space-x-4">
               <button id="menuToggle" class="lg:hidden text-gray-600 hover:text-gray-900">
                  <i class="fas fa-bars text-xl"></i>
               </button>
               <div class="hidden lg:block">
                  <h1 class="text-2xl font-bold text-gray-800">Kelola Sarana & Prasarana</h1>
                  <p class="text-sm text-gray-600">Selamat datang, Admin <?= htmlspecialchars($_SESSION['nama']); ?></p>
               </div>
            </div>

            <div class="flex items-center space-x-3">
               <div class="text-right hidden sm:block">
                  <p class="text-sm font-semibold text-gray-800"><?= htmlspecialchars($_SESSION['nama']); ?></p>
                  <p class="text-xs text-gray-500">Administrator</p>
               </div>
               <div class="relative">
                  <button id="profileBtn" class="flex items-center space-x-2 focus:outline-none">
                     <?php if ($fotoUser && file_exists("../uploads/" . $fotoUser)): ?>
                        <img src="../uploads/<?= htmlspecialchars($fotoUser) ?>" alt="User"
                             class="w-10 h-10 rounded-full border-2 border-teal-500 object-cover">
                     <?php else: ?>
                        <img src="../assets/images/avatar-1.png" alt="User"
                             class="w-10 h-10 rounded-full border-2 border-teal-500 object-cover">
                     <?php endif; ?>
                     <i class="fas fa-chevron-down text-gray-600 text-xs hidden sm:block"></i>
                  </button>
                  <div id="profileDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-2">
                     <a href="profil.php" class="flex items-center space-x-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-user"></i><span>Profil</span>
                     </a>
                     <a href="#" onclick="confirmLogout()" class="flex items-center space-x-2 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                        <i class="fas fa-sign-out-alt"></i><span>Logout</span>
                     </a>
                  </div>
               </div>
            </div>
         </div>
         <div class="lg:hidden px-4 pb-4">
            <h1 class="text-xl font-bold text-gray-800">Kelola Sarana & Prasarana</h1>
            <p class="text-sm text-gray-600">Selamat datang, Admin <?= htmlspecialchars($_SESSION['nama']); ?></p>
         </div>
      </header>

      <main class="flex-1 overflow-y-auto bg-gray-50">
         <div class="px-4 lg:px-8 py-6">

            <!-- STATISTIK -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
               <div class="bg-white rounded-xl shadow-md p-5 hover:shadow-lg transition-shadow duration-200">
                  <div class="flex items-center justify-between">
                     <div><p class="text-gray-500 text-sm">Total</p><h2 class="text-2xl font-bold text-gray-800"><?= $stat['total'] ?></h2></div>
                     <div class="w-10 h-10 bg-teal-100 rounded-full flex items-center justify-center"><i class="fas fa-database text-teal-600"></i></div>
                  </div>
               </div>
               <div class="bg-white rounded-xl shadow-md p-5 hover:shadow-lg transition-shadow duration-200">
                  <div class="flex items-center justify-between">
                     <div><p class="text-gray-500 text-sm">Sarana</p><h2 class="text-2xl font-bold text-gray-800"><?= $stat['sarana'] ?></h2></div>
                     <div class="w-10 h-10 bg-blue-100 rounded-full flex items-center justify-center"><i class="fas fa-building text-blue-600"></i></div>
                  </div>
               </div>
               <div class="bg-white rounded-xl shadow-md p-5 hover:shadow-lg transition-shadow duration-200">
                  <div class="flex items-center justify-between">
                     <div><p class="text-gray-500 text-sm">Prasarana</p><h2 class="text-2xl font-bold text-gray-800"><?= $stat['prasarana'] ?></h2></div>
                     <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center"><i class="fas fa-tools text-green-600"></i></div>
                  </div>
               </div>
            </div>

            <!-- FORM TAMBAH -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">
               <div class="px-6 py-4 border-b border-gray-200">
                  <h2 class="text-xl font-bold text-gray-800"><i class="fas fa-plus-circle mr-2 text-teal-600"></i>Tambah Sarana / Prasarana</h2>
                  <p class="text-sm text-gray-600 mt-1">Isi form di bawah untuk menambahkan data baru</p>
               </div>
               <div class="p-6">
                  <form method="post" class="space-y-4">
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-tag text-gray-400 mr-1"></i>Nama Sarana / Prasarana</label>
                        <input type="text" name="nama_sarana" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200">
                     </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>Lokasi</label>
                        <input type="text" name="lokasi" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200">
                     </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-layer-group text-gray-400 mr-1"></i>Jenis</label>
                        <select name="jenis" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200">
                           <option value="sarana">Sarana</option>
                           <option value="prasarana">Prasarana</option>
                        </select>
                     </div>
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1"><i class="fas fa-info-circle text-gray-400 mr-1"></i>Keterangan</label>
                        <textarea name="keterangan" rows="3" placeholder="Informasi tambahan tentang sarana/prasarana..." class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200"></textarea>
                     </div>
                     <div class="flex justify-end pt-4">
                        <button name="simpan" class="inline-flex items-center px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                           <i class="fas fa-save mr-2"></i>Simpan
                        </button>
                     </div>
                  </form>
               </div>
            </div>

            <!-- FILTER & SEARCH -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">
               <div class="p-6">
                  <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                     <div class="flex flex-wrap gap-2">
                        <a href="?filter=semua&search=<?= urlencode($search) ?>&page=1" class="px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?= $filter=='semua' ? 'bg-teal-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                           <i class="fas fa-list mr-1"></i> Semua
                        </a>
                        <a href="?filter=sarana&search=<?= urlencode($search) ?>&page=1" class="px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?= $filter=='sarana' ? 'bg-blue-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                           <i class="fas fa-building mr-1"></i> Sarana
                        </a>
                        <a href="?filter=prasarana&search=<?= urlencode($search) ?>&page=1" class="px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?= $filter=='prasarana' ? 'bg-green-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                           <i class="fas fa-tools mr-1"></i> Prasarana
                        </a>
                     </div>
                     <form class="w-full md:w-auto">
                        <input type="hidden" name="filter" value="<?= $filter ?>">
                        <div class="flex gap-2">
                           <div class="relative">
                              <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                              <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama atau lokasi..."
                                     class="pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200 w-64">
                           </div>
                           <button class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg transition-colors duration-200">
                              <i class="fas fa-search"></i>
                           </button>
                        </div>
                     </form>
                  </div>
               </div>
            </div>

            <!-- TABLE -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
               <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                  <div>
                     <h2 class="text-xl font-bold text-gray-800"><i class="fas fa-table mr-2 text-teal-600"></i>Data Sarana & Prasarana</h2>
                     <p class="text-sm text-gray-600 mt-1">Total <?= $totalData ?> data ditemukan</p>
                  </div>
                  <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-teal-100 text-teal-800">
                     <i class="fas fa-database mr-1"></i><?= $totalData ?> Data
                  </span>
               </div>

               <!-- Desktop Table -->
               <div class="hidden md:block overflow-x-auto">
                  <table class="min-w-full divide-y divide-gray-200">
                     <thead class="bg-gray-50">
                        <tr>
                           <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">NO</th>
                           <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">JENIS</th>
                           <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">NAMA</th>
                           <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">LOKASI</th>
                           <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">KETERANGAN</th>
                           <th class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">AKSI</th>
                        </tr>
                     </thead>
                     <tbody class="bg-white divide-y divide-gray-200">
                        <?php 
                        $no = $start + 1; 
                        if (mysqli_num_rows($q) === 0): ?>
                           <tr>
                              <td colspan="6" class="px-6 py-12 text-center">
                                 <div class="flex flex-col items-center justify-center text-gray-400">
                                    <i class="fas fa-inbox text-4xl mb-3"></i>
                                    <p class="text-lg font-medium">Belum ada data</p>
                                    <p class="text-sm">Silakan tambahkan sarana atau prasarana baru</p>
                                 </div>
                              </td>
                           </tr>
                        <?php else:
                           mysqli_data_seek($q, 0);
                           while($d = mysqli_fetch_assoc($q)): ?>
                           <tr class="hover:bg-gray-50 transition-colors duration-150">
                              <td class="px-6 py-4 whitespace-nowrap">
                                 <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center text-gray-700 font-semibold"><?= $no++ ?></div>
                              </td>
                              <td class="px-6 py-4 whitespace-nowrap">
                                 <span class="type-badge <?= $d['jenis'] == 'sarana' ? 'type-sarana' : 'type-prasarana' ?>">
                                    <?= $d['jenis'] == 'sarana' ? 'Sarana' : 'Prasarana' ?>
                                 </span>
                              </td>
                              <td class="px-6 py-4 text-sm text-gray-900 font-medium"><?= htmlspecialchars($d['nama_sarana']) ?></td>
                              <td class="px-6 py-4 text-sm text-gray-700">
                                 <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i><?= htmlspecialchars($d['lokasi']) ?>
                              </td>
                              <td class="px-6 py-4 text-sm text-gray-600 max-w-xs truncate"><?= htmlspecialchars($d['keterangan'] ?: '-') ?></td>
                              <td class="px-6 py-4 whitespace-nowrap">
                                 <div class="flex items-center space-x-2">
                                    <button type="button"
                                            data-id="<?= $d['id'] ?>"
                                            data-nama="<?= htmlspecialchars($d['nama_sarana'], ENT_QUOTES) ?>"
                                            data-lokasi="<?= htmlspecialchars($d['lokasi'], ENT_QUOTES) ?>"
                                            data-keterangan="<?= htmlspecialchars($d['keterangan'] ?? '', ENT_QUOTES) ?>"
                                            data-jenis="<?= htmlspecialchars($d['jenis'], ENT_QUOTES) ?>"
                                            class="btn-edit inline-flex items-center px-3 py-1.5 bg-yellow-50 hover:bg-yellow-100 text-yellow-600 text-xs font-medium rounded-lg transition-colors duration-200">
                                       <i class="fas fa-edit mr-1"></i>Edit
                                    </button>
                                    <button type="button"
                                            data-id="<?= $d['id'] ?>"
                                            data-nama="<?= htmlspecialchars($d['nama_sarana'], ENT_QUOTES) ?>"
                                            class="btn-hapus inline-flex items-center px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-medium rounded-lg transition-colors duration-200">
                                       <i class="fas fa-trash mr-1"></i>Hapus
                                    </button>
                                 </div>
                              </td>
                           </tr>
                        <?php endwhile; endif; ?>
                     </tbody>
                  </table>
               </div>

               <!-- Mobile Card View -->
               <div class="md:hidden divide-y divide-gray-200">
                  <?php
                  if (mysqli_num_rows($q) === 0): ?>
                     <div class="p-8 text-center">
                        <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                        <p class="text-gray-500">Belum ada data</p>
                     </div>
                  <?php else:
                     $no = $start + 1;
                     mysqli_data_seek($q, 0);
                     while($d = mysqli_fetch_assoc($q)): ?>
                     <div class="p-4 hover:bg-gray-50 transition-colors duration-150">
                        <div class="flex items-center space-x-2 mb-2">
                           <span class="inline-flex items-center justify-center w-6 h-6 bg-gray-100 text-gray-700 text-xs font-semibold rounded-full"><?= $no++ ?></span>
                           <span class="type-badge <?= $d['jenis'] == 'sarana' ? 'type-sarana' : 'type-prasarana' ?>"><?= $d['jenis'] == 'sarana' ? 'Sarana' : 'Prasarana' ?></span>
                        </div>
                        <h3 class="text-sm font-semibold text-gray-900 mb-1"><?= htmlspecialchars($d['nama_sarana']) ?></h3>
                        <p class="text-sm text-gray-600 mb-1"><i class="fas fa-map-marker-alt text-gray-400 mr-1"></i><?= htmlspecialchars($d['lokasi']) ?></p>
                        <?php if($d['keterangan']): ?>
                        <p class="text-xs text-gray-500 mb-2"><i class="fas fa-info-circle text-gray-400 mr-1"></i><?= htmlspecialchars($d['keterangan']) ?></p>
                        <?php endif; ?>
                        <div class="flex justify-end space-x-2 mt-2">
                           <button type="button"
                                   data-id="<?= $d['id'] ?>"
                                   data-nama="<?= htmlspecialchars($d['nama_sarana'], ENT_QUOTES) ?>"
                                   data-lokasi="<?= htmlspecialchars($d['lokasi'], ENT_QUOTES) ?>"
                                   data-keterangan="<?= htmlspecialchars($d['keterangan'] ?? '', ENT_QUOTES) ?>"
                                   data-jenis="<?= htmlspecialchars($d['jenis'], ENT_QUOTES) ?>"
                                   class="btn-edit inline-flex items-center px-3 py-1.5 bg-yellow-50 hover:bg-yellow-100 text-yellow-600 text-xs font-medium rounded-lg">
                              <i class="fas fa-edit mr-1"></i>Edit
                           </button>
                           <button type="button"
                                   data-id="<?= $d['id'] ?>"
                                   data-nama="<?= htmlspecialchars($d['nama_sarana'], ENT_QUOTES) ?>"
                                   class="btn-hapus inline-flex items-center px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-medium rounded-lg">
                              <i class="fas fa-trash mr-1"></i>Hapus
                           </button>
                        </div>
                     </div>
                     <?php endwhile; endif; ?>
               </div>

               <!-- Pagination -->
               <?php if($totalPage > 1): ?>
               <div class="px-6 py-4 border-t border-gray-200">
                  <div class="flex flex-wrap justify-center gap-2">
                     <?php for($i=1;$i<=$totalPage;$i++): ?>
                        <a href="?page=<?= $i ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>"
                           class="px-4 py-2 rounded-lg text-sm font-medium transition-all duration-200 <?= $i==$page ? 'bg-teal-600 text-white shadow-md' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                           <?= $i ?>
                        </a>
                     <?php endfor; ?>
                  </div>
               </div>
               <?php endif; ?>
            </div>

         </div>
      </main>
   </div>
</div>

<!-- Modal Edit Sarana -->
<!-- Modal Edit Sarana -->
<div id="editModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-md">
        <!-- Card Header -->
        <div class="px-6 py-4 border-b border-gray-200 flex justify-between items-center">
            <h3 class="text-xl font-bold text-gray-800">
                <i class="fas fa-edit text-teal-600 mr-2"></i>Edit Sarana / Prasarana
            </h3>
            <button type="button" id="btnCloseModal" class="text-gray-400 hover:text-gray-600 text-2xl leading-none">&times;</button>
        </div>

        <!-- Form Body -->
        <form method="post" class="p-6 space-y-4">
            <input type="hidden" name="id" id="edit_id">

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-building text-gray-400 mr-1"></i> Nama
                </label>
                <input type="text" name="nama_sarana" id="edit_nama" required
                       placeholder="Masukkan nama sarana/prasarana"
                       class="form-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i> Lokasi
                </label>
                <input type="text" name="lokasi" id="edit_lokasi" required
                       placeholder="Masukkan lokasi"
                       class="form-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-tag text-gray-400 mr-1"></i> Jenis
                </label>
                <select name="jenis" id="edit_jenis"
                        class="form-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                    <option value="sarana">Sarana</option>
                    <option value="prasarana">Prasarana</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    <i class="fas fa-info-circle text-gray-400 mr-1"></i> Keterangan
                </label>
                <textarea name="keterangan" id="edit_keterangan" rows="3"
                          placeholder="Masukkan keterangan (opsional)"
                          class="form-input w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent resize-none"></textarea>
            </div>

            <!-- Button Actions -->
            <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                <button type="button" id="btnBatalModal"
                        class="inline-flex items-center gap-2 bg-gray-100 hover:bg-gray-200 text-gray-700 px-5 py-2 rounded-lg text-sm font-medium transition duration-200">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button type="submit" name="update"
                        class="inline-flex items-center gap-2 bg-teal-600 hover:bg-teal-700 text-white px-5 py-2 rounded-lg text-sm font-medium transition duration-200">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- SEMUA JS DI BAWAH — TIDAK ADA script.js eksternal yang bisa bentrok -->
<script>
document.addEventListener('DOMContentLoaded', function () {

   /* ================================================
      TOAST HELPER
   ================================================ */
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

   /* ================================================
      NOTIFIKASI STATUS
   ================================================ */
   const params = new URLSearchParams(window.location.search);
   const status = params.get('status');
   if (status === 'tambah')  Toast.fire({ icon: 'success', title: 'Data berhasil ditambahkan!' });
   if (status === 'update')  Toast.fire({ icon: 'success', title: 'Data berhasil diperbarui!' });
   if (status === 'hapus')   Toast.fire({ icon: 'success', title: 'Data berhasil dihapus!' });
   if (status) {
      const url = new URL(window.location.href);
      url.searchParams.delete('status');
      window.history.replaceState({}, document.title, url.toString());
   }

   /* ================================================
      MODAL — OPEN / CLOSE
   ================================================ */
   const editModal    = document.getElementById('editModal');
   const btnClose     = document.getElementById('btnCloseModal');
   const btnBatal     = document.getElementById('btnBatalModal');

   function openModal()  { editModal.classList.remove('hidden'); }
   function closeModal() { editModal.classList.add('hidden'); }

   btnClose.addEventListener('click', closeModal);
   btnBatal.addEventListener('click', closeModal);

   // Klik di luar modal → tutup
   editModal.addEventListener('click', function (e) {
      if (e.target === editModal) closeModal();
   });

   /* ================================================
      TOMBOL EDIT — pakai event delegation
   ================================================ */
   document.body.addEventListener('click', function (e) {
      const btnEdit = e.target.closest('.btn-edit');
      if (btnEdit) {
         document.getElementById('edit_id').value         = btnEdit.dataset.id;
         document.getElementById('edit_nama').value       = btnEdit.dataset.nama;
         document.getElementById('edit_lokasi').value     = btnEdit.dataset.lokasi;
         document.getElementById('edit_keterangan').value = btnEdit.dataset.keterangan || '';
         document.getElementById('edit_jenis').value      = btnEdit.dataset.jenis;
         openModal();
         return;
      }

      /* ================================================
         TOMBOL HAPUS — pakai event delegation
      ================================================ */
      const btnHapus = e.target.closest('.btn-hapus');
      if (btnHapus) {
         const id   = btnHapus.dataset.id;
         const nama = btnHapus.dataset.nama;
         Swal.fire({
            title: 'Hapus Data?',
            html: `Apakah Anda yakin ingin menghapus <strong>${nama}</strong>?<br>Data yang dihapus tidak dapat dikembalikan.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: '<i class="fas fa-trash mr-1"></i> Ya, Hapus!',
            cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
            reverseButtons: true
         }).then((result) => {
            if (result.isConfirmed) {
               window.location.href = '?hapus=' + id;
            }
         });
      }
   });

   /* ================================================
      DROPDOWN PROFIL
   ================================================ */
   const profileBtn      = document.getElementById('profileBtn');
   const profileDropdown = document.getElementById('profileDropdown');
   if (profileBtn && profileDropdown) {
      profileBtn.addEventListener('click', function (e) {
         e.stopPropagation();
         profileDropdown.classList.toggle('hidden');
      });
      document.addEventListener('click', function (e) {
         if (!profileBtn.contains(e.target) && !profileDropdown.contains(e.target)) {
            profileDropdown.classList.add('hidden');
         }
      });
   }

   /* ================================================
      MOBILE MENU
   ================================================ */
   const menuToggle = document.getElementById('menuToggle');
   const menuOverlay = document.getElementById('menuOverlay');
   const sidebar = document.querySelector('aside');
   if (menuToggle && menuOverlay && sidebar) {
      menuToggle.addEventListener('click', function () {
         sidebar.classList.toggle('-translate-x-full');
         menuOverlay.classList.toggle('hidden');
      });
      menuOverlay.addEventListener('click', function () {
         sidebar.classList.add('-translate-x-full');
         menuOverlay.classList.add('hidden');
      });
   }

});

/* ================================================
   CONFIRM LOGOUT (perlu di luar DOMContentLoaded
   karena dipanggil via onclick di HTML)
================================================ */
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