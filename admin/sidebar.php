<?php
// File: user/sidebar.php
// Pastikan session sudah dimulai di file utama
?>
<aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-50 w-64 bg-gradient-to-b from-gray-800 to-gray-900 text-white transform transition-transform duration-300 ease-in-out mobile-menu-closed lg:mobile-menu-open">
    
    <!-- Logo -->
    <div class="flex items-center justify-between px-6 py-5 border-b border-gray-700">
        <div class="flex items-center space-x-3">
            <a href="index_login.php">
                <div class="w-45 h-45 rounded-lg flex items-center justify-center">
                    <img src="../assets/images/logo-horizontal-white.png" alt="Logo Lapor" class="h-auto w-auto">
                </div>
            </a>
        </div>
        
        <!-- Mobile Close Button -->
        <button id="closeSidebar" class="lg:hidden text-gray-400 hover:text-white">
            <i class="fas fa-times text-xl"></i>
        </button>
    </div>

    <!-- Navigation -->
    <nav class="mt-6 px-4">
        <ul class="sidebar-menu space-y-2">
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200">
                    <i class="fas fa-tachometer-alt w-5"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'kelola_sarana.php' ? 'active' : '' ?>">
                <a href="kelola_sarana.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200">
                    <i class="fas fa-edit w-5"></i>
                    <span>Kelola Sarana</span>
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'kelola_laporan.php' ? 'active' : '' ?>">
                <a href="kelola_laporan.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200">
                    <i class="fas fa-folder-open w-5"></i>
                    <span>Kelola Laporan</span>
                </a>
            </li>
             <li class="<?= basename($_SERVER['PHP_SELF']) == 'kelola_user.php' ? 'active' : '' ?>">
                <a href="kelola_user.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200">
                    <i class="fas fa-history w-5"></i>
                    <span>Kelola User</span>
                </a>
            </li>
            <li class="<?= basename($_SERVER['PHP_SELF']) == 'riwayat_laporan.php' ? 'active' : '' ?>">
                <a href="riwayat_laporan.php" class="flex items-center space-x-3 px-4 py-3 rounded-lg hover:bg-gray-700 transition-colors duration-200">
                    <i class="fas fa-history w-5"></i>
                    <span>Riwayat Laporan</span>
                </a>
            </li>
           
        </ul>
    </nav>
</aside> <!-- PENTING: Tutup tag aside -->

<!-- CSS khusus untuk sidebar -->
<style>
    /* Sidebar active state */
    .sidebar-menu li.active a {
        background: #0f766e;
        color: white;
    }
    
    /* Mobile menu toggle */
    .mobile-menu-open {
        transform: translateX(0) !important;
    }
    
    .mobile-menu-closed {
        transform: translateX(-100%) !important;
    }
    
    /* Pastikan sidebar visible di desktop */
    @media (min-width: 1024px) {
        #sidebar {
            transform: translateX(0) !important;
        }
    }
</style>



