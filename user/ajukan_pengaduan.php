<?php
session_start();

/* anti cache keras */
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

/* kunci akses halaman user */
if (
    empty($_SESSION['id']) ||
    empty($_SESSION['role']) ||
    $_SESSION['role'] !== 'user'
) {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

include '../config/koneksi.php';

$user_id = $_SESSION['id'];

/* ============================
   AMBIL ERROR FOTO DARI SESSION
============================ */
$fotoErrorMsg = null;
if(!empty($_SESSION['foto_error'])){
    $fotoErrorMsg = $_SESSION['foto_error'];
    unset($_SESSION['foto_error']);
    unset($_SESSION['form_data']);
}

/* ============================
   DATA USER
============================ */
$qUser = mysqli_query($koneksi,"
    SELECT username, nama
    FROM users
    WHERE id='$user_id'
");
$dataUser = mysqli_fetch_assoc($qUser);


/* ============================
   HAPUS DATA
============================ */
if(isset($_GET['hapus'])){

    $id = intval($_GET['hapus']);

    $q = mysqli_query($koneksi,"
        SELECT foto_bukti
        FROM pengaduan
        WHERE id='$id'
        AND user_id='$user_id'
        AND status='baru'
    ");

    if(mysqli_num_rows($q) > 0){

        $d = mysqli_fetch_assoc($q);

        if($d['foto_bukti'] && file_exists("../uploads/".$d['foto_bukti'])){
            unlink("../uploads/".$d['foto_bukti']);
        }

        mysqli_query($koneksi,"
            DELETE FROM pengaduan
            WHERE id='$id'
            AND user_id='$user_id'
            AND status='baru'
        ");

        header("Location: ajukan_pengaduan.php?status=hapus");
        exit;
    }

    header("Location: ajukan_pengaduan.php");
    exit;
}


/* ============================
   AMBIL DATA EDIT
============================ */
$edit = false;
$dataEdit = [];

if(isset($_GET['edit'])){

    $id = intval($_GET['edit']);

    $q = mysqli_query($koneksi,"
        SELECT *
        FROM pengaduan
        WHERE id='$id'
        AND user_id='$user_id'
        AND status='baru'
    ");

    if(mysqli_num_rows($q) > 0){
        $edit = true;
        $dataEdit = mysqli_fetch_assoc($q);
    }
}


/* ============================
   SIMPAN / UPDATE
============================ */
if(isset($_POST['simpan'])){

    $sarana_id   = intval($_POST['sarana_id']);
    $judul       = mysqli_real_escape_string($koneksi,$_POST['judul']);
    $isi         = mysqli_real_escape_string($koneksi,$_POST['isi_laporan']);
    $kategori    = mysqli_real_escape_string($koneksi,$_POST['kategori']);
    $lokasi      = mysqli_real_escape_string($koneksi,$_POST['lokasi']);

    $namaFile   = null;
    $fotoError  = null;
    $maxSize    = 2 * 1024 * 1024; // 2 MB

    if(!empty($_FILES['foto']['name'])){

        $uploadError = $_FILES['foto']['error'];
        $fileSize    = $_FILES['foto']['size'];
        $ext         = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        $allow       = ['jpg','jpeg','png','webp'];

        if($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE || $fileSize > $maxSize){
            $fotoError = 'Ukuran foto melebihi batas maksimal 2 MB. Silakan pilih foto yang lebih kecil.';
        } elseif(!in_array($ext, $allow)){
            $fotoError = 'Format foto tidak didukung. Gunakan JPG, JPEG, PNG, atau WEBP.';
        } elseif($uploadError !== UPLOAD_ERR_OK){
            $fotoError = 'Gagal mengupload foto. Silakan coba lagi.';
        } else {
            $namaFile = uniqid('foto_').'.'.$ext;

            if(!is_dir("../uploads")){
                mkdir("../uploads",0777,true);
            }

            move_uploaded_file(
                $_FILES['foto']['tmp_name'],
                "../uploads/".$namaFile
            );
        }
    }

    // Jika ada error foto, batalkan simpan dan kembalikan ke form
    if($fotoError){
        // Simpan sementara ke session agar bisa ditampilkan setelah redirect
        $_SESSION['foto_error']    = $fotoError;
        $_SESSION['form_data']     = $_POST;
        $redirectParam = !empty($_POST['id_pengaduan']) ? '?edit='.$_POST['id_pengaduan'] : '';
        header("Location: ajukan_pengaduan.php".$redirectParam);
        exit;
    }

    /* ================= UPDATE ================= */
    if(!empty($_POST['id_pengaduan'])){

        $id = intval($_POST['id_pengaduan']);

        $q = mysqli_query($koneksi,"
            SELECT foto_bukti
            FROM pengaduan
            WHERE id='$id'
            AND user_id='$user_id'
            AND status='baru'
        ");

        if(mysqli_num_rows($q) > 0){

            $lama = mysqli_fetch_assoc($q);

            if($namaFile){

                if($lama['foto_bukti'] && file_exists("../uploads/".$lama['foto_bukti'])){
                    unlink("../uploads/".$lama['foto_bukti']);
                }

                mysqli_query($koneksi,"
                    UPDATE pengaduan SET
                        sarana_id='$sarana_id',
                        lokasi='$lokasi',
                        judul='$judul',
                        isi_laporan='$isi',
                        kategori='$kategori',
                        foto_bukti='$namaFile'
                    WHERE id='$id'
                    AND user_id='$user_id'
                    AND status='baru'
                ");

            }else{

                mysqli_query($koneksi,"
                    UPDATE pengaduan SET
                        sarana_id='$sarana_id',
                        lokasi='$lokasi',
                        judul='$judul',
                        isi_laporan='$isi',
                        kategori='$kategori'
                    WHERE id='$id'
                    AND user_id='$user_id'
                    AND status='baru'
                ");
            }
        }

        header("Location: ajukan_pengaduan.php?status=update");
        exit;

    }else{

        mysqli_query($koneksi,"
           INSERT INTO pengaduan
            (user_id,sarana_id,lokasi,judul,isi_laporan,kategori,foto_bukti)
           VALUES
            ('$user_id','$sarana_id','$lokasi','$judul','$isi','$kategori','$namaFile')
        ");

        header("Location: ajukan_pengaduan.php?status=kirim");
        exit;
    }
}


/* ============================
   DATA SARANA + PRASARANA
============================ */
$qSarana = mysqli_query($koneksi,"
    SELECT id,nama_sarana,lokasi,jenis
    FROM sarana
    ORDER BY jenis,nama_sarana ASC
");


/* ============================
   DATA PENGADUAN USER
============================ */
$qData = mysqli_query($koneksi,"
    SELECT 
        p.*,
        s.nama_sarana,
        s.lokasi
    FROM pengaduan p
    JOIN sarana s ON p.sarana_id = s.id
    WHERE p.user_id='$user_id'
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
   <title>Laporin - <?= $edit ? 'Edit Pengaduan' : 'Ajukan Pengaduan' ?></title>
   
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
      
      ::-webkit-scrollbar { width: 8px; height: 8px; }
      ::-webkit-scrollbar-track { background: #f1f1f1; }
      ::-webkit-scrollbar-thumb { background: #888; border-radius: 4px; }
      ::-webkit-scrollbar-thumb:hover { background: #555; }
      
      .status-badge { padding: 0.25rem 0.75rem; border-radius: 9999px; font-size: 0.75rem; font-weight: 500; }
      .status-baru { background-color: #dbeafe; color: #1e40af; }
      .status-diproses { background-color: #d1fae5; color: #065f46; }
      .status-selesai { background-color: #fee2e2; color: #991b1b; }
      .kategori-urgent { background-color: #fee2e2; color: #991b1b; }
      .kategori-penting { background-color: #fef3c7; color: #92400e; }
      .kategori-normal { background-color: #f3f4f6; color: #374151; }
      
      input:focus, select:focus, textarea:focus {
         outline: none; ring: 2px; ring-color: #0f766e; border-color: #0f766e;
      }
      
      .readonly-field {
         @apply w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700;
      }

      select {
         appearance: none;
         background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%236B7280'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M19 9l-7 7-7-7'%3E%3C/path%3E%3C/svg%3E");
         background-repeat: no-repeat;
         background-position: right 0.75rem center;
         background-size: 1.25rem;
         padding-right: 2.5rem;
      }

      input[type="radio"] + span { transition: color 0.2s; }
      input[type="radio"]:checked + span { color: #0f766e; font-weight: 500; }
      input[type="radio"]:hover + span { color: #0f766e; }

      select optgroup { font-weight: 600; color: #374151; background-color: #f9fafb; }
      select option { padding: 0.5rem; }
   </style>
</head>

<body class="bg-gray-50">

<!-- Mobile Menu Overlay -->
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
                  <h1 class="text-2xl font-bold text-gray-800">
                     <?= $edit ? 'Edit Pengaduan' : 'Ajukan Pengaduan' ?>
                  </h1>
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
         
         <div class="lg:hidden px-4 pb-4">
            <h1 class="text-xl font-bold text-gray-800">
               <?= $edit ? 'Edit Pengaduan' : 'Ajukan Pengaduan' ?>
            </h1>
            <p class="text-sm text-gray-600">Selamat datang, <?= htmlspecialchars($_SESSION['nama']); ?></p>
         </div>
      </header>

      <!-- Main Content Area -->
      <main class="flex-1 overflow-y-auto bg-gray-50">
         <div class="px-4 lg:px-8 py-6">

            <!-- Form Pengaduan -->
            <div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">
               
               <div class="px-6 py-4 border-b border-gray-200">
                  <h2 class="text-xl font-bold text-gray-800">
                     <i class="fas fa-edit mr-2 text-teal-600"></i>
                     <?= $edit ? 'Form Edit Pengaduan' : 'Form Pengajuan Pengaduan' ?>
                  </h2>
                  <p class="text-sm text-gray-600 mt-1">
                     <?= $edit ? 'Ubah data pengaduan Anda' : 'Isi form berikut untuk mengajukan pengaduan baru' ?>
                  </p>
               </div>

               <div class="p-6">
                  <form method="post" enctype="multipart/form-data" id="formPengaduan" class="space-y-6">

                     <?php if($edit): ?>
                        <input type="hidden" name="id_pengaduan" value="<?= $dataEdit['id'] ?>">
                     <?php endif; ?>

                     <!-- Informasi Pelapor (Read-only) -->
                     <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                           <label class="block text-sm font-medium text-gray-700 mb-1">
                              <i class="fas fa-user text-gray-400 mr-1"></i>
                              NISN
                           </label>
                           <input type="text" readonly 
                                  class="readonly-field w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700"
                                  value="<?= htmlspecialchars($dataUser['username']) ?>">
                        </div>
                        <div>
                           <label class="block text-sm font-medium text-gray-700 mb-1">
                              <i class="fas fa-id-card text-gray-400 mr-1"></i>
                              Nama Lengkap
                           </label>
                           <input type="text" readonly 
                                  class="readonly-field w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700"
                                  value="<?= htmlspecialchars($dataUser['nama']) ?>">
                        </div>
                     </div>

                     <!-- Fasilitas -->
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-building text-gray-400 mr-1"></i>
                           Sarana / Prasarana <span class="text-red-500">*</span>
                        </label>
                        
                        <div class="mb-3 flex space-x-4">
                           <label class="inline-flex items-center">
                              <input type="radio" name="jenis_fasilitas" id="jenis_sarana" value="sarana" 
                                     class="w-4 h-4 text-teal-600 border-gray-300 focus:ring-teal-500"
                                     onchange="filterFasilitas('sarana')" 
                                     <?= (!$edit || (isset($dataEdit) && $dataEdit['jenis_fasilitas'] ?? '' == 'sarana')) ? 'checked' : '' ?>>
                              <span class="ml-2 text-sm text-gray-700">Sarana</span>
                           </label>
                           <label class="inline-flex items-center">
                              <input type="radio" name="jenis_fasilitas" id="jenis_prasarana" value="prasarana" 
                                     class="w-4 h-4 text-teal-600 border-gray-300 focus:ring-teal-500"
                                     onchange="filterFasilitas('prasarana')"
                                     <?= ($edit && isset($dataEdit) && ($dataEdit['jenis_fasilitas'] ?? '') == 'prasarana') ? 'checked' : '' ?>>
                              <span class="ml-2 text-sm text-gray-700">Prasarana</span>
                           </label>
                        </div>
                        
                        <select name="sarana_id" id="fasilitasSelect" required
                                class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200">
                           <option value="">Pilih fasilitas</option>
                           <?php
                           $allSarana = [];
                           mysqli_data_seek($qSarana, 0);
                           while($s = mysqli_fetch_assoc($qSarana)) {
                               $allSarana[] = $s;
                           }
                           ?>
                        </select>
                     </div>

                     <textarea id="saranaData" class="hidden"><?= htmlspecialchars(json_encode($allSarana)) ?></textarea>

                     <!-- Lokasi -->
                     <div>
                        <div class="flex items-center justify-between mb-1">
                           <label class="block text-sm font-medium text-gray-700">
                              <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                              Lokasi <span class="text-red-500">*</span>
                           </label>
                           <button type="button" id="toggleLokasiBtn"
                                   onclick="toggleLokasiManual()"
                                   class="inline-flex items-center px-3 py-1 text-xs font-medium rounded-full bg-teal-50 text-teal-700 border border-teal-200 hover:bg-teal-100 transition-colors duration-200">
                              <i class="fas fa-pencil-alt mr-1.5"></i>
                              <span id="toggleLokasiLabel">Edit Manual</span>
                           </button>
                        </div>
                        <div class="relative">
                           <input type="text" name="lokasi" id="lokasiInput" required readonly
                                  class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700 cursor-not-allowed transition-colors duration-200"
                                  placeholder="Lokasi akan terisi otomatis sesuai sarana/prasarana yang dipilih"
                                  value="<?= $edit ? htmlspecialchars($dataEdit['lokasi'] ?? '') : '' ?>">
                           <span id="lokasiAutoIcon" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400" title="Terisi otomatis">
                              <i class="fas fa-magic text-xs"></i>
                           </span>
                        </div>
                        <p id="lokasiHint" class="text-xs text-gray-500 mt-1">
                           <i class="fas fa-info-circle mr-1"></i>
                           Lokasi terisi otomatis berdasarkan sarana/prasarana yang dipilih. Klik <strong>Edit Manual</strong> jika ingin mengubah.
                        </p>
                     </div>

                     <!-- Judul -->
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-heading text-gray-400 mr-1"></i>
                           Judul Pengaduan <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="judul" required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200"
                               placeholder="Masukkan judul pengaduan"
                               value="<?= $edit?htmlspecialchars($dataEdit['judul']):'' ?>">
                     </div>

                     <!-- Kategori -->
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-tag text-gray-400 mr-1"></i>
                           Kategori <span class="text-red-500">*</span>
                        </label>
                        <select name="kategori" required 
                                class="w-full px-4 py-2.5 bg-white border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200">
                           <option value="">Pilih kategori</option>
                           <option value="ringan" <?= $edit && $dataEdit['kategori']=='ringan'?'selected':'' ?>>Ringan</option>
                           <option value="parah" <?= $edit && $dataEdit['kategori']=='parah'?'selected':'' ?>>Parah</option>

                        </select>
                     </div>

                     <!-- Isi Laporan -->
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-file-alt text-gray-400 mr-1"></i>
                           Isi Laporan <span class="text-red-500">*</span>
                        </label>
                        <textarea name="isi_laporan" required rows="5"
                                  class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200"
                                  placeholder="Tuliskan detail pengaduan Anda..."><?= $edit?htmlspecialchars($dataEdit['isi_laporan']):'' ?></textarea>
                     </div>

                     <!-- Foto Bukti -->
                     <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                           <i class="fas fa-camera text-gray-400 mr-1"></i>
                           Foto Bukti
                        </label>
                        
                        <?php if($fotoErrorMsg): ?>
                           <div class="mb-3 flex items-start space-x-2 px-4 py-3 bg-red-50 border border-red-200 rounded-lg">
                              <i class="fas fa-exclamation-circle text-red-500 mt-0.5 flex-shrink-0"></i>
                              <p class="text-sm text-red-600"><?= htmlspecialchars($fotoErrorMsg) ?></p>
                           </div>
                        <?php endif; ?>

                        <?php if($edit && $dataEdit['foto_bukti'] && file_exists("../uploads/".$dataEdit['foto_bukti'])): ?>
                           <div class="mb-3 p-3 bg-gray-50 rounded-lg border border-gray-200">
                              <p class="text-xs text-gray-600 mb-2">Foto saat ini:</p>
                              <img src="../uploads/<?= $dataEdit['foto_bukti'] ?>" 
                                   alt="Foto Bukti" 
                                   class="w-40 h-30 object-cover rounded-lg border-2 border-gray-300">
                           </div>
                        <?php endif; ?>
                        
                        <input type="file" name="foto" id="foto"
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-teal-500 focus:border-teal-500 transition-colors duration-200"
                               accept=".jpg,.jpeg,.png,.webp"
                               onchange="validateFotoSize(this)">
                        <p id="fotoSizeError" class="hidden text-xs text-red-600 mt-1 font-medium">
                           <i class="fas fa-exclamation-circle mr-1"></i>
                           Ukuran foto melebihi 2 MB. Silakan pilih foto yang lebih kecil.
                        </p>
                        <p class="text-xs text-gray-500 mt-1">
                           <i class="fas fa-info-circle mr-1"></i>
                           Format: JPG, JPEG, PNG, WEBP. Maksimal 2MB
                        </p>
                     </div>

                     <!-- Tombol Submit -->
                     <div class="flex justify-end space-x-3 pt-4 border-t border-gray-200">
                        <a href="ajukan_pengaduan.php" 
                           class="inline-flex items-center px-5 py-2.5 bg-gray-200 hover:bg-gray-300 text-gray-700 text-sm font-medium rounded-lg transition-colors duration-200">
                           <i class="fas fa-times mr-2"></i>
                           Batal
                        </a>
                        <!-- Tombol submit pakai type="button" agar dikonfirmasi dulu -->
                        <button type="button" onclick="konfirmasiSimpan()"
                                class="inline-flex items-center px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                           <i class="fas <?= $edit ? 'fa-save' : 'fa-paper-plane' ?> mr-2"></i>
                           <?= $edit ? 'Update Pengaduan' : 'Kirim Pengaduan' ?>
                        </button>
                     </div>
                  </form>
               </div>
            </div>

            <!-- Card Footer -->
            <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
               <a href="detail_pengaduan.php" 
                  class="inline-flex items-center px-5 py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-sm font-medium rounded-lg transition-colors duration-200 shadow-sm">
                  <i class="fas fa-list mr-2"></i>
                  Lihat Semua Pengaduan
               </a>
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

   if (status === 'kirim') {
      Toast.fire({ icon: 'success', title: 'Pengaduan berhasil dikirim!' });
   } else if (status === 'update') {
      Toast.fire({ icon: 'success', title: 'Pengaduan berhasil diperbarui!' });
   } else if (status === 'hapus') {
      Toast.fire({ icon: 'success', title: 'Pengaduan berhasil dihapus!' });
   }

   /* Bersihkan query param dari URL tanpa reload */
   if (status) {
      const url = new URL(window.location.href);
      url.searchParams.delete('status');
      window.history.replaceState({}, document.title, url.toString());
   }
})();

/* =====================================================
   VALIDASI UKURAN FOTO (CLIENT-SIDE)
===================================================== */
const MAX_FOTO_SIZE = 2 * 1024 * 1024; // 2 MB

function validateFotoSize(input) {
   const errorEl = document.getElementById('fotoSizeError');
   if (input.files && input.files[0]) {
      if (input.files[0].size > MAX_FOTO_SIZE) {
         errorEl.classList.remove('hidden');
         input.classList.add('border-red-400', 'bg-red-50');
         input.value = ''; // Reset input
         return false;
      }
   }
   errorEl.classList.add('hidden');
   input.classList.remove('border-red-400', 'bg-red-50');
   return true;
}

/* =====================================================
   KONFIRMASI KIRIM / UPDATE PENGADUAN
===================================================== */
const isEdit = <?= $edit ? 'true' : 'false' ?>;

function konfirmasiSimpan() {
   /* Validasi HTML5 dulu */
   const form = document.getElementById('formPengaduan');
   if (!form.checkValidity()) {
      form.reportValidity();
      return;
   }

   /* Validasi ukuran foto */
   const fotoInput = document.getElementById('foto');
   if (!validateFotoSize(fotoInput)) {
      fotoInput.focus();
      return;
   }

   const judul = document.querySelector('input[name="judul"]').value.trim();

   Swal.fire({
      title: isEdit ? 'Update Pengaduan?' : 'Kirim Pengaduan?',
      html: isEdit
         ? `Perubahan pada pengaduan <strong>"${judul}"</strong> akan disimpan.`
         : `Apakah Anda Sudah Yakin Dengan Kelengkapan Data Pengaduan<strong>"${judul}"</strong>.`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#0f766e',
      cancelButtonColor: '#6b7280',
      confirmButtonText: isEdit
         ? '<i class="fas fa-save mr-1"></i> Ya, Update!'
         : '<i class="fas fa-paper-plane mr-1"></i> Ya, Kirim!',
      cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
      reverseButtons: true
   }).then((result) => {
      if (result.isConfirmed) {
         /* Tambahkan hidden input name="simpan" lalu submit */
         const input = document.createElement('input');
         input.type  = 'hidden';
         input.name  = 'simpan';
         input.value = '1';
         form.appendChild(input);
         form.submit();
      }
   });
}

/* =====================================================
   KONFIRMASI HAPUS PENGADUAN
===================================================== */
function konfirmasiHapus(id, judul) {
   Swal.fire({
      title: 'Hapus Pengaduan?',
      html: `Pengaduan <strong>"${judul}"</strong> akan dihapus permanen.`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc2626',
      cancelButtonColor: '#6b7280',
      confirmButtonText: '<i class="fas fa-trash mr-1"></i> Ya, Hapus!',
      cancelButtonText: '<i class="fas fa-times mr-1"></i> Batal',
      reverseButtons: true
   }).then((result) => {
      if (result.isConfirmed) {
         window.location.href = 'ajukan_pengaduan.php?hapus=' + id;
      }
   });
}

/* =====================================================
   FASILITAS FILTER (tidak diubah)
===================================================== */
const saranaData = JSON.parse(document.getElementById('saranaData').value);
const selectElement = document.getElementById('fasilitasSelect');
const editValue = <?= $edit ? $dataEdit['sarana_id'] : 'null' ?>;

/* Apakah mode manual aktif */
let lokasiManualMode = false;

function toggleLokasiManual() {
   const lokasiInput = document.getElementById('lokasiInput');
   const toggleBtn   = document.getElementById('toggleLokasiBtn');
   const toggleLabel = document.getElementById('toggleLokasiLabel');
   const autoIcon    = document.getElementById('lokasiAutoIcon');
   const hint        = document.getElementById('lokasiHint');

   lokasiManualMode = !lokasiManualMode;

   if (lokasiManualMode) {
      lokasiInput.removeAttribute('readonly');
      lokasiInput.classList.remove('bg-gray-50', 'cursor-not-allowed');
      lokasiInput.classList.add('bg-white');
      lokasiInput.focus();

      toggleBtn.classList.remove('bg-teal-50', 'text-teal-700', 'border-teal-200');
      toggleBtn.classList.add('bg-amber-50', 'text-amber-700', 'border-amber-300');
      toggleLabel.textContent = 'Pakai Otomatis';
      toggleBtn.querySelector('i').className = 'fas fa-undo mr-1.5';

      autoIcon.innerHTML = '<i class="fas fa-pencil-alt text-xs text-amber-500"></i>';

      hint.innerHTML = '<i class="fas fa-exclamation-triangle mr-1 text-amber-500"></i>'
         + 'Mode <strong>edit manual</strong> aktif. Ketik lokasi sesuai kebutuhan, atau klik <strong>Pakai Otomatis</strong> untuk kembali ke lokasi dari sarana.';
      hint.className = 'text-xs text-amber-600 mt-1';
   } else {
      lokasiInput.setAttribute('readonly', true);
      lokasiInput.classList.add('bg-gray-50', 'cursor-not-allowed');
      lokasiInput.classList.remove('bg-white');

      toggleBtn.classList.add('bg-teal-50', 'text-teal-700', 'border-teal-200');
      toggleBtn.classList.remove('bg-amber-50', 'text-amber-700', 'border-amber-300');
      toggleLabel.textContent = 'Edit Manual';
      toggleBtn.querySelector('i').className = 'fas fa-pencil-alt mr-1.5';

      autoIcon.innerHTML = '<i class="fas fa-magic text-xs"></i>';

      hint.innerHTML = '<i class="fas fa-info-circle mr-1"></i>'
         + 'Lokasi terisi otomatis berdasarkan sarana/prasarana yang dipilih. Klik <strong>Edit Manual</strong> jika ingin mengubah.';
      hint.className = 'text-xs text-gray-500 mt-1';

      updateLokasi();
   }
}

function updateLokasi() {
   if (lokasiManualMode) return;

   const selectedId  = selectElement.value;
   const lokasiInput = document.getElementById('lokasiInput');
   if (selectedId) {
      const selectedItem = saranaData.find(item => item.id == selectedId);
      lokasiInput.value  = selectedItem ? (selectedItem.lokasi || '') : '';
   } else {
      lokasiInput.value = '';
   }
}

function filterFasilitas(jenis) {
   const currentValue = selectElement.value;
   selectElement.innerHTML = '<option value="">Pilih fasilitas</option>';
   
   const filteredData = saranaData.filter(item => item.jenis === jenis);
   filteredData.sort((a, b) => a.nama_sarana.localeCompare(b.nama_sarana));
   
   filteredData.forEach(item => {
      const option = document.createElement('option');
      option.value = item.id;
      option.textContent = item.nama_sarana;
      if ((editValue && item.id == editValue) || (!editValue && item.id == currentValue)) {
         option.selected = true;
      }
      selectElement.appendChild(option);
   });
   
   if (filteredData.length === 0) {
      const option = document.createElement('option');
      option.value = "";
      option.textContent = `Tidak ada ${jenis} tersedia`;
      option.disabled = true;
      selectElement.appendChild(option);
   }

   /* Update lokasi setelah filter */
   updateLokasi();
}

/* Update lokasi setiap kali pilihan sarana berubah */
selectElement.addEventListener('change', updateLokasi);

document.addEventListener('DOMContentLoaded', function() {
   const saranaRadio    = document.getElementById('jenis_sarana');
   const prasaranaRadio = document.getElementById('jenis_prasarana');
   
   if (editValue) {
      const editedItem = saranaData.find(item => item.id == editValue);
      if (editedItem) {
         if (editedItem.jenis === 'sarana') {
            saranaRadio.checked = true;
            filterFasilitas('sarana');
         } else {
            prasaranaRadio.checked = true;
            filterFasilitas('prasarana');
         }
      } else {
         filterFasilitas('sarana');
      }
   } else {
      filterFasilitas('sarana');
   }
});
</script>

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

</body>
</html>