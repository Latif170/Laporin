<?php
session_start();

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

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

/* =========================
   SEARCH & FILTER
========================= */
$search     = $_GET['search'] ?? '';
$kategori   = $_GET['kategori'] ?? '';
$sarana     = $_GET['sarana'] ?? '';
$tgl_awal   = $_GET['tgl_awal'] ?? '';
$tgl_akhir  = $_GET['tgl_akhir'] ?? '';

$where = "WHERE p.status='selesai'";

if (!empty($search)) {
    $search = mysqli_real_escape_string($koneksi, $search);
    $where .= " AND (
        p.judul LIKE '%$search%' OR
        u.nama LIKE '%$search%' OR
        s.nama_sarana LIKE '%$search%'
    )";
}

if (!empty($kategori)) {
    $kategori = mysqli_real_escape_string($koneksi, $kategori);
    $where .= " AND p.kategori='$kategori'";
}

if (!empty($sarana)) {
    $sarana = mysqli_real_escape_string($koneksi, $sarana);
    $where .= " AND p.sarana_id='$sarana'";
}

if (!empty($tgl_awal) && !empty($tgl_akhir)) {
    $tgl_awal = mysqli_real_escape_string($koneksi, $tgl_awal);
    $tgl_akhir = mysqli_real_escape_string($koneksi, $tgl_akhir);
    $where .= " AND DATE(p.tanggal_pengaduan) BETWEEN '$tgl_awal' AND '$tgl_akhir'";
}

/* =========================
   EXPORT CSV
========================= */
if (isset($_GET['export']) && $_GET['export'] == '1') {

    $bulan = $_GET['bulan'] ?? date('m');
    $tahun = $_GET['tahun'] ?? date('Y');
    
    $bulan = mysqli_real_escape_string($koneksi, $bulan);
    $tahun = mysqli_real_escape_string($koneksi, $tahun);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="laporan_'.$bulan.'_'.$tahun.'.csv"');

    $output = fopen("php://output", "w");
    fputcsv($output, ['Tanggal','Pelapor','Sarana','Lokasi','Judul','Kategori']);

    $qExport = mysqli_query($koneksi,"
        SELECT p.*, u.nama AS nama_user, s.nama_sarana, s.lokasi
        FROM pengaduan p
        JOIN users u ON p.user_id = u.id
        JOIN sarana s ON p.sarana_id = s.id
        WHERE p.status='selesai'
        AND MONTH(p.tanggal_pengaduan)='$bulan'
        AND YEAR(p.tanggal_pengaduan)='$tahun'
    ");

    while($row = mysqli_fetch_assoc($qExport)){
        fputcsv($output, [
            $row['tanggal_pengaduan'],
            $row['nama_user'],
            $row['nama_sarana'],
            $row['lokasi'],
            $row['judul'],
            $row['kategori']
        ]);
    }

    fclose($output);
    exit;
}

/* =========================
   EXPORT PDF
========================= */
if (isset($_GET['export']) && $_GET['export'] == 'pdf') {

    $bulan = $_GET['bulan'] ?? date('m');
    $tahun = $_GET['tahun'] ?? date('Y');

    $bulan = mysqli_real_escape_string($koneksi, $bulan);
    $tahun = mysqli_real_escape_string($koneksi, $tahun);

    $namaBulan = [
        1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',
        5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',
        9=>'September',10=>'Oktober',11=>'November',12=>'Desember'
    ];
    $labelBulan = $namaBulan[(int)$bulan] . ' ' . $tahun;

    $qPdf = mysqli_query($koneksi,"
        SELECT p.*, u.nama AS nama_user, s.nama_sarana, s.lokasi
        FROM pengaduan p
        JOIN users u ON p.user_id = u.id
        JOIN sarana s ON p.sarana_id = s.id
        WHERE p.status='selesai'
        AND MONTH(p.tanggal_pengaduan)='$bulan'
        AND YEAR(p.tanggal_pengaduan)='$tahun'
        ORDER BY p.tanggal_pengaduan ASC
    ");

    $rows = [];
    while ($r = mysqli_fetch_assoc($qPdf)) $rows[] = $r;
    $total = count($rows);

    // Generate print-ready HTML page
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan Selesai - ' . $labelBulan . '</title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: Arial, sans-serif; font-size: 11px; color: #222; background:#fff; }
  .page { width: 100%; padding: 20px 30px; }
  .header { text-align: center; border-bottom: 2px solid #0f766e; padding-bottom: 12px; margin-bottom: 16px; }
  .header h1 { font-size: 16px; font-weight: bold; color: #0f766e; margin-bottom: 2px; }
  .header h2 { font-size: 13px; font-weight: bold; color: #333; margin-bottom: 2px; }
  .header p { font-size: 10px; color: #555; }
  .meta { display: flex; justify-content: space-between; margin-bottom: 14px; font-size: 10px; color: #555; }
  table { width: 100%; border-collapse: collapse; margin-top: 6px; }
  thead tr { background-color: #0f766e; color: #fff; }
  thead th { padding: 7px 8px; text-align: left; font-size: 10px; font-weight: bold; border: 1px solid #0a5f58; }
  tbody tr:nth-child(even) { background-color: #f0fafa; }
  tbody tr:nth-child(odd) { background-color: #ffffff; }
  tbody td { padding: 6px 8px; border: 1px solid #d1d5db; vertical-align: top; font-size: 10px; }
  .badge { display:inline-block; padding: 1px 7px; border-radius: 9999px; font-size: 9px; font-weight: bold; }
  .badge-urgent { background:#fee2e2; color:#991b1b; }
  .badge-penting { background:#fef9c3; color:#92400e; }
  .badge-biasa { background:#f3f4f6; color:#374151; }
  .footer { margin-top: 20px; font-size: 10px; color: #555; text-align: right; border-top: 1px solid #ddd; padding-top: 10px; }
  .summary { margin-bottom: 14px; background: #f0fafa; border: 1px solid #99f6e4; border-radius: 6px; padding: 10px 14px; }
  .summary span { font-weight: bold; color: #0f766e; }
  @media print {
    body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .no-print { display: none !important; }
    @page { size: A4 landscape; margin: 15mm; }
  }
  .btn-print { display:inline-flex; align-items:center; gap:6px; background:#0f766e; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-size:12px; cursor:pointer; margin-bottom:14px; }
  .btn-print:hover { background:#0a5f58; }
  .btn-close { display:inline-flex; align-items:center; gap:6px; background:#6b7280; color:#fff; border:none; padding:8px 18px; border-radius:6px; font-size:12px; cursor:pointer; margin-bottom:14px; margin-left:8px; }
</style>
</head>
<body>
<div class="page">
  <div class="no-print" style="margin-bottom:10px;">
    <button class="btn-print" onclick="window.print()">&#128438; Cetak / Simpan PDF</button>
    <button class="btn-close" onclick="window.close()">&#x2715; Tutup</button>
  </div>

  <div class="header">
    <h1>&#128203; LAPORIN - Sistem Pengaduan Fasilitas</h1>
    <h2>LAPORAN RIWAYAT PENGADUAN SELESAI</h2>
    <p>Periode: ' . $labelBulan . '</p>
  </div>

  <div class="meta">
    <span>Dicetak oleh: Administrator</span>
    <span>Tanggal cetak: ' . date('d/m/Y H:i') . '</span>
  </div>

  <div class="summary">
    Total laporan selesai periode ' . $labelBulan . ': <span>' . $total . ' laporan</span>
  </div>

  <table>
    <thead>
      <tr>
        <th style="width:30px">No</th>
        <th style="width:90px">Tanggal</th>
        <th style="width:110px">Pelapor</th>
        <th style="width:110px">Sarana</th>
        <th style="width:100px">Lokasi</th>
        <th>Judul Laporan</th>
        <th style="width:65px">Kategori</th>
      </tr>
    </thead>
    <tbody>';

    if ($total === 0) {
        echo '<tr><td colspan="7" style="text-align:center;padding:20px;color:#888;">Tidak ada data laporan pada periode ini</td></tr>';
    } else {
        foreach ($rows as $i => $r) {
            $badgeClass = $r['kategori'] === 'urgent' ? 'badge-urgent' : ($r['kategori'] === 'penting' ? 'badge-penting' : 'badge-biasa');
            $tgl = date('d/m/Y H:i', strtotime($r['tanggal_pengaduan']));
            $bg = ($i % 2 === 0) ? '' : '';
            echo '<tr>
              <td style="text-align:center">' . ($i+1) . '</td>
              <td>' . htmlspecialchars($tgl) . '</td>
              <td>' . htmlspecialchars($r['nama_user']) . '</td>
              <td>' . htmlspecialchars($r['nama_sarana']) . '</td>
              <td>' . htmlspecialchars($r['lokasi']) . '</td>
              <td>' . htmlspecialchars($r['judul']) . '</td>
              <td><span class="badge ' . $badgeClass . '">' . htmlspecialchars($r['kategori']) . '</span></td>
            </tr>';
        }
    }

    echo '    </tbody>
  </table>

  <div class="footer">
    Dokumen ini digenerate otomatis oleh sistem Laporin &mdash; ' . date('d/m/Y H:i:s') . '
  </div>
</div>
<script>
  // Auto trigger print dialog setelah halaman siap
  window.addEventListener("load", function() {
    setTimeout(function() { window.print(); }, 500);
  });
</script>
</body>
</html>';
    exit;
}

/* =========================
   LIST DATA
========================= */
$qList = mysqli_query($koneksi,"
    SELECT p.*, u.nama AS nama_user, s.nama_sarana, s.lokasi
    FROM pengaduan p
    JOIN users u ON p.user_id = u.id
    JOIN sarana s ON p.sarana_id = s.id
    $where
    ORDER BY p.tanggal_pengaduan DESC
");

/* =========================
   DETAIL
========================= */
$dataDetail = null;

if(isset($_GET['detail'])){
    $id = intval($_GET['detail']);
    
    $qDetail = mysqli_query($koneksi,"
        SELECT
            p.*,
            u.nama AS nama_user,
            s.nama_sarana,
            s.lokasi
        FROM pengaduan p
        JOIN users u ON p.user_id = u.id
        JOIN sarana s ON p.sarana_id = s.id
        WHERE p.id='$id'
        AND p.status='selesai'
        LIMIT 1
    ");
    
    $dataDetail = mysqli_fetch_assoc($qDetail);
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
    <title>Laporin - Admin - Riwayat Laporan Selesai</title>
    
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
        
        /* filter form style */
        .filter-input {
            transition: all 0.2s ease;
        }
        .filter-input:focus {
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
                        <h1 class="text-2xl font-bold text-gray-800"><?= $dataDetail ? 'Detail Riwayat' : 'Riwayat Laporan Selesai' ?></h1>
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
                <h1 class="text-xl font-bold text-gray-800"><?= $dataDetail ? 'Detail Riwayat' : 'Riwayat Laporan Selesai' ?></h1>
                <p class="text-sm text-gray-600">Selamat datang, Admin <?= htmlspecialchars($adminName); ?></p>
            </div>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-y-auto bg-gray-50">
            <div class="px-4 lg:px-8 py-6">

                <?php if(!$dataDetail): ?>

                <!-- ===================== FILTER & EXPORT SECTION ===================== -->
                <div class="bg-white rounded-xl shadow-md p-5 mb-6">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-gray-200 pb-3 mb-4">
                        <h2 class="text-lg font-semibold text-gray-800">
                            <i class="fas fa-filter mr-2 text-teal-600"></i> Filter Laporan
                        </h2>
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-info-circle mr-1"></i> Menampilkan laporan dengan status selesai
                        </div>
                    </div>
                    
                    <!-- Filter Form -->
                    <form method="GET" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-6 gap-4">
                        <input type="text" name="search" placeholder="Cari judul, pelapor, sarana..." 
                               value="<?= htmlspecialchars($search) ?>"
                               class="filter-input border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent">
                        
                        <select name="kategori" class="filter-input border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="">Kategori</option>
                            <option value="urgent" <?= $kategori == 'urgent' ? 'selected' : '' ?>>Urgent</option>
                            <option value="penting" <?= $kategori == 'penting' ? 'selected' : '' ?>>Penting</option>
                        </select>
                        
                        <select name="sarana" class="filter-input border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                            <option value="">Sarana</option>
                            <?php
                            $qSarana = mysqli_query($koneksi,"SELECT id, nama_sarana FROM sarana ORDER BY nama_sarana");
                            while($s = mysqli_fetch_assoc($qSarana)){
                                $selected = ($sarana == $s['id']) ? 'selected' : '';
                                echo "<option value='{$s['id']}' $selected>" . htmlspecialchars($s['nama_sarana']) . "</option>";
                            }
                            ?>
                        </select>
                        
                        <input type="date" name="tgl_awal" value="<?= htmlspecialchars($tgl_awal) ?>" 
                               class="filter-input border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                               placeholder="Tanggal Awal">
                        
                        <input type="date" name="tgl_akhir" value="<?= htmlspecialchars($tgl_akhir) ?>" 
                               class="filter-input border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500"
                               placeholder="Tanggal Akhir">
                        
                        <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition duration-200 flex items-center justify-center gap-2">
                            <i class="fas fa-search"></i> Terapkan
                        </button>
                    </form>
                    
                    <!-- Export Form -->
                    <div class="mt-5 pt-3 border-t border-gray-100 flex flex-wrap justify-between items-center gap-3">
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-download mr-1"></i> Ekspor data berdasarkan bulan/tahun
                        </div>
                        <form method="GET" class="flex flex-wrap items-center gap-3" id="exportForm">
                            <select name="bulan" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                                <?php for($i=1;$i<=12;$i++): 
                                    $bulanSelected = (isset($_GET['bulan']) && $_GET['bulan'] == $i) ? 'selected' : '';
                                ?>
                                    <option value="<?= $i ?>" <?= $bulanSelected ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                            
                            <select name="tahun" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-500">
                                <?php for($y=date('Y');$y>=2020;$y--): 
                                    $tahunSelected = (isset($_GET['tahun']) && $_GET['tahun'] == $y) ? 'selected' : '';
                                ?>
                                    <option value="<?= $y ?>" <?= $tahunSelected ?>><?= $y ?></option>
                                <?php endfor; ?>
                            </select>
                            
                            <button type="submit" name="export" value="1" class="bg-teal-600 hover:bg-teal-700 text-white px-4 py-1.5 rounded-lg text-sm font-medium transition duration-200 flex items-center gap-2">
                                <i class="fas fa-file-csv"></i> Export CSV
                            </button>
                            <button type="submit" name="export" value="pdf" class="bg-red-600 hover:bg-red-700 text-white px-4 py-1.5 rounded-lg text-sm font-medium transition duration-200 flex items-center gap-2">
                                <i class="fas fa-file-pdf"></i> Export PDF
                            </button>
                        </form>
                    </div>
                </div>

                <!-- ===================== TABEL RIWAYAT ===================== -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    
                    <!-- Card Header -->
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">
                                <i class="fas fa-history mr-2 text-teal-600"></i>
                                Riwayat Laporan Selesai
                            </h2>
                            <?php
                            // hitung total setelah filter
                            $countQuery = mysqli_query($koneksi,"
                                SELECT COUNT(*) AS jml 
                                FROM pengaduan p
                                JOIN users u ON p.user_id = u.id
                                JOIN sarana s ON p.sarana_id = s.id
                                $where
                            ");
                            $jumlahFilter = mysqli_fetch_assoc($countQuery)['jml'];
                            ?>
                            <p class="text-sm text-gray-600 mt-1">Menampilkan <?= $jumlahFilter ?> laporan selesai</p>
                        </div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-teal-100 text-teal-800">
                            <i class="fas fa-database mr-1"></i>
                            <?= $jumlahFilter ?> Data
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
                                    <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php 
                                $no = 1; 
                                if (mysqli_num_rows($qList) === 0) {
                                ?>
                                    <tr>
                                        <td colspan="8" class="px-6 py-12 text-center">
                                            <div class="flex flex-col items-center justify-center text-gray-400">
                                                <i class="fas fa-inbox text-4xl mb-3"></i>
                                                <p class="text-lg font-medium">Tidak ada laporan ditemukan</p>
                                                <p class="text-sm">Coba ubah filter atau cari dengan kata kunci lain</p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                } else {
                                    while($d = mysqli_fetch_assoc($qList)): 
                                ?>
                                    <tr class="hover:bg-gray-50 transition-colors duration-150">
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 bg-gray-100 rounded-full flex items-center justify-center text-gray-700 font-semibold text-sm">
                                                    <?= $no++; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                            <?= date('d/m/Y H:i', strtotime($d['tanggal_pengaduan'])); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900 font-medium">
                                            <?= htmlspecialchars($d['nama_user']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900">
                                            <?= htmlspecialchars($d['nama_sarana']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-700">
                                            <?= htmlspecialchars($d['lokasi']); ?>
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900 max-w-xs truncate">
                                            <?= htmlspecialchars($d['judul']); ?>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                                            <?php
                                            $warnaKategori =
                                                $d['kategori']=='urgent'  ? 'bg-red-100 text-red-700' :
                                                ($d['kategori']=='penting' ? 'bg-yellow-100 text-yellow-700' :
                                                                        'bg-gray-100 text-gray-700');
                                            ?>
                                            <span class="px-2 py-1 rounded-full text-xs font-medium <?= $warnaKategori ?>">
                                                <?= htmlspecialchars($d['kategori']) ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <div class="flex items-center space-x-2">
                                                <a href="riwayat_laporan.php?detail=<?= $d['id'] ?>&search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori) ?>&sarana=<?= urlencode($sarana) ?>&tgl_awal=<?= urlencode($tgl_awal) ?>&tgl_akhir=<?= urlencode($tgl_akhir) ?>"
                                                   class="inline-flex items-center px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-600 text-xs font-medium rounded-lg transition-colors duration-200"
                                                   title="Detail">
                                                    <i class="fas fa-eye mr-1"></i> Detail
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
                        $noMobile = 1;
                        mysqli_data_seek($qList, 0);
                        
                        if (mysqli_num_rows($qList) === 0) {
                        ?>
                            <div class="p-8 text-center">
                                <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                                <p class="text-gray-500">Tidak ada laporan ditemukan</p>
                            </div>
                        <?php
                        } else {
                            while($d = mysqli_fetch_assoc($qList)):
                        ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors duration-150">
                                <div class="flex justify-between items-start mb-3">
                                    <div class="flex-1">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center space-x-2">
                                                <span class="inline-flex items-center justify-center w-6 h-6 bg-gray-100 text-gray-700 text-xs font-semibold rounded-full">
                                                    <?= $noMobile++; ?>
                                                </span>
                                                <span class="text-xs text-gray-500">
                                                    <?= date('d/m/Y H:i', strtotime($d['tanggal_pengaduan'])); ?>
                                                </span>
                                            </div>
                                            <?php
                                            $warnaMobile = $d['kategori']=='urgent' ? 'bg-red-100 text-red-700' : ($d['kategori']=='penting' ? 'bg-yellow-100 text-yellow-700' : 'bg-gray-100 text-gray-700');
                                            ?>
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium <?= $warnaMobile ?>">
                                                <?= htmlspecialchars($d['kategori']) ?>
                                            </span>
                                        </div>
                                        <h3 class="text-sm font-semibold text-gray-900 mb-1"><?= htmlspecialchars($d['judul']); ?></h3>
                                        <p class="text-sm text-gray-600 mb-1">
                                            <i class="fas fa-user text-gray-400 mr-1"></i>
                                            <?= htmlspecialchars($d['nama_user']); ?>
                                        </p>
                                        <p class="text-sm text-gray-600 mb-1">
                                            <i class="fas fa-building text-gray-400 mr-1"></i>
                                            <?= htmlspecialchars($d['nama_sarana']); ?>
                                        </p>
                                        <p class="text-xs text-gray-500 mb-2">
                                            <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                                            <?= htmlspecialchars($d['lokasi']); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex justify-end">
                                    <a href="riwayat_laporan.php?detail=<?= $d['id'] ?>&search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori) ?>&sarana=<?= urlencode($sarana) ?>&tgl_awal=<?= urlencode($tgl_awal) ?>&tgl_akhir=<?= urlencode($tgl_akhir) ?>"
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

                <!-- ===================== DETAIL RIWAYAT ===================== -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden">
                    
                    <!-- Card Header -->
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h2 class="text-xl font-bold text-gray-800">
                            <i class="fas fa-file-alt mr-2 text-teal-600"></i>
                            Detail Laporan Selesai
                            <span class="status-badge status-selesai ml-2">Selesai</span>
                        </h2>
                    </div>

                    <!-- Card Body -->
                    <div class="p-6 space-y-6">

                        <!-- Back Button -->
                        <div class="flex items-center mb-4">
                            <a href="riwayat_laporan.php?search=<?= urlencode($search) ?>&kategori=<?= urlencode($kategori) ?>&sarana=<?= urlencode($sarana) ?>&tgl_awal=<?= urlencode($tgl_awal) ?>&tgl_akhir=<?= urlencode($tgl_akhir) ?>"
                               class="inline-flex items-center text-sm text-blue-600 hover:text-blue-800 transition-colors duration-200">
                                <i class="fas fa-arrow-left mr-2"></i>
                                Kembali ke Riwayat Laporan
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
                                    <?= htmlspecialchars($dataDetail['nama_user'] ?? '-') ?>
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
                                    <?= date('d/m/Y H:i', strtotime($dataDetail['tanggal_pengaduan'] ?? 'now')) ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-building text-gray-400 mr-1"></i>
                                    Sarana
                                </label>
                                <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                                    <?= htmlspecialchars($dataDetail['nama_sarana'] ?? '-') ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-map-marker-alt text-gray-400 mr-1"></i>
                                    Lokasi
                                </label>
                                <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                                    <?= htmlspecialchars($dataDetail['lokasi'] ?? '-') ?>
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">
                                    <i class="fas fa-tag text-gray-400 mr-1"></i>
                                    Kategori
                                </label>
                                <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                                    <?= htmlspecialchars($dataDetail['kategori'] ?? '-') ?>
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
                                <?= htmlspecialchars($dataDetail['judul'] ?? '-') ?>
                            </div>
                        </div>

                        <!-- ISI LAPORAN -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-file-alt text-gray-400 mr-1"></i>
                                Isi Laporan
                            </label>
                            <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700 min-h-[100px]">
                                <?= nl2br(htmlspecialchars($dataDetail['isi_laporan'] ?? '-')) ?>
                            </div>
                        </div>

                        <!-- FOTO BUKTI -->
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

                        <!-- TANGGAPAN ADMIN -->
                        <?php if(!empty($dataDetail['tanggapan'])): ?>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                <i class="fas fa-comment-dots text-gray-400 mr-1"></i>
                                Tanggapan Admin
                            </label>
                            <div class="w-full px-4 py-2.5 bg-gray-50 border border-gray-300 rounded-lg text-gray-700">
                                <?= nl2br(htmlspecialchars($dataDetail['tanggapan'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>

                <?php endif; ?>

            </div>
        </main>

    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../assets/js/script.js"></script>

<script>
// Export form: PDF opens in new tab, CSV stays same tab
(function() {
    var form = document.getElementById('exportForm');
    if (!form) return;
    form.addEventListener('submit', function(e) {
        var exportVal = form.querySelector('[name="export"]') 
            ? document.activeElement.value 
            : null;
        if (exportVal === 'pdf') {
            form.target = '_blank';
        } else {
            form.target = '_self';
        }
    });
    // Handle button clicks directly
    form.querySelectorAll('button[name="export"]').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (this.value === 'pdf') {
                form.target = '_blank';
            } else {
                form.target = '_self';
            }
        });
    });
})();



// Confirm Logout function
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