    <?php
    session_start();

    /* anti cache keras (agar tombol back tidak memunculkan halaman ini) */
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: no-cache, no-store, must-revalidate");
    header("Pragma: no-cache");
    header("Expires: 0");

    /* kunci akses halaman user */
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
    ?>

    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Laporin</title>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <script src="https://cdn.tailwindcss.com"></script>

        <link href="https://cdn.jsdelivr.net/npm/daisyui@5" rel="stylesheet" type="text/css" />
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>

        <!-- SweetAlert2 CSS -->
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            primary: {
                                DEFAULT: '#0d9488',
                                dark: '#0f766e',
                                light: '#14b8a6',
                                50: '#f0fdfa',
                                100: '#ccfbf1',
                                600: '#0d9488',
                                700: '#0f766e',
                                800: '#115e59',
                                900: '#134e4a',
                            }
                        },
                        animation: {
                            'fadeInLeft': 'fadeInLeft 1s ease forwards',
                            'fadeInRight': 'fadeInRight 1s ease forwards',
                            'fadeInUp': 'fadeInUp 0.6s ease forwards',
                        },
                        keyframes: {
                            fadeInLeft: {
                                'from': { opacity: '0', transform: 'translateX(-50px)' },
                                'to': { opacity: '1', transform: 'translateX(0)' },
                            },
                            fadeInRight: {
                                'from': { opacity: '0', transform: 'translateX(50px)' },
                                'to': { opacity: '1', transform: 'translateX(0)' },
                            },
                            fadeInUp: {
                                'from': { opacity: '0', transform: 'translateY(30px)' },
                                'to': { opacity: '1', transform: 'translateY(0)' },
                            },
                        }
                    }
                }
            }
        </script>
        <style>
            /* Scrollbar */
            ::-webkit-scrollbar { width: 8px; }
            ::-webkit-scrollbar-track { background: #f0fdfa; }
            ::-webkit-scrollbar-thumb { background: #0d9488; border-radius: 4px; }
            ::-webkit-scrollbar-thumb:hover { background: #0f766e; }

            html { scroll-behavior: smooth; }

            .card-anim { opacity: 0; transform: translateY(30px); transition: opacity 0.6s ease, transform 0.6s ease; }
            .card-anim.visible { opacity: 1; transform: translateY(0); }

            .timeline-line {
                position: absolute;
                top: 40px;
                left: 10%;
                right: 10%;
                height: 3px;
                background: linear-gradient(to right, #0d9488, #14b8a6, #0d9488);
                z-index: 0;
            }

            .step-icon { transition: background-color 0.3s, color 0.3s, transform 0.3s; }
            .step:hover .step-icon { background-color: #0d9488 !important; color: white !important; transform: scale(1.1); }

            .feature-item { transition: transform 0.3s, box-shadow 0.3s; }
            .feature-item:hover { transform: translateX(10px); box-shadow: 0 8px 20px rgba(13,148,136,0.2); }

            .card-hover { transition: transform 0.3s, box-shadow 0.3s; }
            .card-hover:hover { transform: translateY(-10px); box-shadow: 0 12px 28px rgba(13,148,136,0.2); }

            .nav-link { position: relative; }
            .nav-link::after {
                content: '';
                position: absolute;
                width: 0;
                height: 2px;
                bottom: -5px;
                left: 0;
                background-color: #0d9488;
                transition: width 0.3s;
            }
            .nav-link:hover::after { width: 100%; }

            .mobile-menu { max-height: 0; overflow: hidden; transition: max-height 0.4s ease; }
            .mobile-menu.open { max-height: 400px; }

            .hero-img { transition: transform 0.5s; transform: perspective(1000px) rotateY(-8deg); }
            .hero-img:hover { transform: perspective(1000px) rotateY(0deg); }

            .btn-lift { transition: transform 0.2s, box-shadow 0.2s; }
            .btn-lift:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(13,148,136,0.35); }

            .footer-link { transition: color 0.2s, padding-left 0.2s; }
            .footer-link:hover { color: #14b8a6; padding-left: 6px; }

            .footer-heading { position: relative; padding-bottom: 10px; }
            .footer-heading::after {
                content: '';
                position: absolute;
                left: 0; bottom: 0;
                width: 40px; height: 2px;
                background-color: #0d9488;
            }

            @keyframes gentleShake {
                0%, 100% { background-position: center center; }
                50% { background-position: calc(50% + 5px) center; }
                75% { background-position: calc(50% - 5px) center; }
            }

            .animate-gentle-shake {
                animation: gentleShake 4s ease-in-out infinite;
            }
        </style>
    </head>
    <body class="bg-gray-50 text-gray-700 font-sans">

        <!-- ========== NAVBAR ========== -->
        <nav id="navbar" class="fixed top-0 w-full bg-white z-50 shadow-sm transition-shadow duration-300">
            <div class="max-w-6xl mx-auto px-5 flex items-center justify-between h-16">
                <!-- Logo -->
                <a href="#beranda" class="flex items-center gap-2">
                    <img class="w-auto h-10" src="../assets/images/logo-horizontal.png" alt="logo">
                </a>

                <!-- Desktop Menu -->
                <ul class="hidden md:flex gap-8">
                    <li><a href="#beranda" class="nav-link text-gray-700 font-medium hover:text-teal-600 transition-colors">Beranda</a></li>
                    <li><a href="#tentang" class="nav-link text-gray-700 font-medium hover:text-teal-600 transition-colors">Tentang</a></li>
                    <li><a href="#alur" class="nav-link text-gray-700 font-medium hover:text-teal-600 transition-colors">Alur Pengaduan</a></li>
                </ul>

            <!-- Desktop Buttons -->
            <div class="hidden md:flex gap-3 items-center">
                <a href="dashboard.php" class="btn-lift px-5 py-2 rounded-lg bg-teal-600 text-white font-semibold hover:bg-teal-700 transition-colors">Dashboard</a>
                <div class="dropdown dropdown-end">
                    <div tabindex="0" role="button" class="btn m-1"><?= htmlspecialchars($_SESSION['nama']); ?></div>
                    <ul tabindex="-1" class="dropdown-content menu bg-base-100 rounded-box z-1 w-52 p-2 shadow-sm">
                        <!-- MODIFIKASI: href diganti # dan tambah onclick confirmLogout() -->
                        <li class="mt-1">
    <a href="profil.php" class="px-4 py-2 rounded-lg border border-teal-400 text-teal-600 font-semibold text-sm hover:bg-teal-50 transition-colors flex items-center gap-2">
        <i class="fas fa-user"></i> Profil
    </a>
</li>
<li class="mt-1">
    <a href="#" onclick="confirmLogout()" class="px-4 py-2 rounded-lg border border-teal-400 text-teal-600 font-semibold text-sm hover:bg-red-50 transition-colors flex items-center gap-2">
        <i class="fas fa-sign-out-alt"></i> Logout
    </a>
</li>
                    </ul>
                </div>
            </div>

                <!-- Hamburger -->
                <button id="hamburger" class="md:hidden text-teal-600 text-2xl focus:outline-none">
                    <i class="fas fa-bars" id="hamburger-icon"></i>
                </button>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="mobile-menu md:hidden bg-white border-t border-gray-100">
                <ul class="flex flex-col items-center py-4 gap-1">
                    <li><a href="#beranda" class="mobile-link block py-2 px-4 text-gray-700 font-medium hover:text-teal-600 transition-colors">Beranda</a></li>
                    <li><a href="#tentang" class="mobile-link block py-2 px-4 text-gray-700 font-medium hover:text-teal-600 transition-colors">Tentang</a></li>
                    <li><a href="#alur" class="mobile-link block py-2 px-4 text-gray-700 font-medium hover:text-teal-600 transition-colors">Alur Pengaduan</a></li>
                    <li class="mt-3 flex gap-3">
                        <a href="dashboard.php" class="px-4 py-2 rounded-lg bg-teal-600 text-white font-semibold text-sm hover:bg-teal-700 transition-colors">Dashboard</a>
                    </li>
                    <!-- MODIFIKASI: Tambah tombol logout di mobile menu -->
                    <li class="mt-1">
                        
                        <a href="#" onclick="confirmLogout()" class="px-4 py-2 rounded-lg border border-red-400 text-red-500 font-semibold text-sm hover:bg-red-50 transition-colors flex items-center gap-2">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <!-- HERO -->
        <section id="beranda" class="relative min-h-screen overflow-hidden flex items-center">
            <div class="absolute inset-0 z-0">
                <img src="../assets/images/home-bg-1.png" 
                    alt="Background Hero"
                    class="w-full h-full object-cover opacity-20"
                    onerror="this.style.display='none'">
            </div>
            
            <div class="container mx-auto px-5 py-20 relative z-10 w-full">
                <div class="max-w-6xl mx-auto flex flex-col md:flex-row items-center justify-between gap-10">
                    <div class="flex-1 animate-fadeInLeft text-center md:text-left">
                        <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-teal-800 leading-tight mb-5">
                            Sistem Pengaduan<br><span class="text-teal-600">Sarana Sekolah</span>
                        </h1>
                        <p class="text-lg text-gray-500 mb-8 max-w-lg mx-auto md:mx-0">
                            Laporkan kerusakan fasilitas sekolah dengan mudah, cepat, dan transparan.
                        </p>
                        <div class="flex flex-col sm:flex-row gap-4 justify-center md:justify-start">
                            <a href="dashboard.php"class="btn-lift px-8 py-3 rounded-xl border-2 border-teal-600 text-teal-700 font-bold text-lg hover:bg-teal-600 hover:text-white transition-colors text-center transform hover:-translate-y-1 duration-300">Dashboard</a>
                        </div>
                    </div>
                    
                    <div class="flex-1 flex justify-center items-center animate-fadeInRight">
                        <div class="relative perspective-1000">
                            <div class="relative transform-gpu animate-float-3d" style="transform-style: preserve-3d;">
                                <img src="../assets/images/ex-mark.png"
                                    alt="Example Illustration"
                                    class="w-80 h-80 md:w-95 md:h-95 object-contain relative z-10 
                                            animate-float-rotate drop-shadow-2xl
                                            hover:scale-110 hover:rotate-2 hover:skew-y-1
                                            transition-all duration-500 ease-out
                                            filter drop-shadow-[0_20px_20px_rgba(13,148,136,0.3)]">
                                <div class="absolute inset-0 -z-5 flex items-center justify-center">
                                    <div class="w-72 h-72 md:w-85 md:h-85 rounded-full 
                                                bg-gradient-to-r from-teal-400/20 via-emerald-400/20 to-teal-400/20
                                                animate-spin-slow blur-xl">
                                    </div>
                                </div>
                            </div>
                            <div class="absolute inset-0 pointer-events-none group-hover:animate-ripple"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== TENTANG ========== -->
        <section id="tentang" class="py-20 bg-white">
            <div class="max-w-6xl mx-auto px-5">
                <div class="text-center mb-14">
                    <h2 class="text-3xl md:text-4xl font-extrabold text-teal-800 mb-3">Tentang Aplikasi</h2>
                    <p class="text-gray-500 max-w-2xl mx-auto">Aplikasi ini membantu warga sekolah melaporkan kerusakan sarana dan fasilitas secara online, cepat, dan terpantau.</p>
                </div>

                <div class="flex flex-wrap justify-center gap-6">
                    <!-- Card 1 -->
                    <div class="card-anim card-hover bg-white border border-gray-100 rounded-2xl p-8 shadow-md flex-1 min-w-[250px] max-w-[340px]">
                        <div class="w-16 h-16 rounded-2xl bg-teal-100 flex items-center justify-center mb-5">
                            <i class="fas fa-mobile-alt text-teal-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-teal-800 mb-3">Mudah Digunakan</h3>
                        <p class="text-gray-500">Antarmuka yang sederhana dan intuitif memudahkan semua pengguna untuk melaporkan kerusakan fasilitas sekolah.</p>
                    </div>
                    <!-- Card 2 -->
                    <div class="card-anim card-hover bg-white border border-gray-100 rounded-2xl p-8 shadow-md flex-1 min-w-[250px] max-w-[340px]" style="transition-delay: 0.15s;">
                        <div class="w-16 h-16 rounded-2xl bg-teal-100 flex items-center justify-center mb-5">
                            <i class="fas fa-link text-teal-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-teal-800 mb-3">Terintegrasi</h3>
                        <p class="text-gray-500">Sistem yang terintegrasi antara user dan admin memastikan laporan dapat dipantau dan ditindaklanjuti dengan cepat.</p>
                    </div>
                    <!-- Card 3 -->
                    <div class="card-anim card-hover bg-white border border-gray-100 rounded-2xl p-8 shadow-md flex-1 min-w-[250px] max-w-[340px]" style="transition-delay: 0.3s;">
                        <div class="w-16 h-16 rounded-2xl bg-teal-100 flex items-center justify-center mb-5">
                            <i class="fas fa-chart-line text-teal-600 text-2xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-teal-800 mb-3">Transparan</h3>
                        <p class="text-gray-500">Setiap laporan memiliki status dan tanggapan yang dapat dilihat oleh pelapor, memastikan transparansi proses.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== ALUR PENGADUAN ========== -->
        <section id="alur" class="py-20 bg-gray-50">
            <div class="max-w-6xl mx-auto px-5">
                <div class="text-center mb-14">
                    <h2 class="text-3xl md:text-4xl font-extrabold text-teal-800 mb-3">Alur Pengaduan</h2>
                    <p class="text-gray-500 max-w-2xl mx-auto">Proses pengaduan kerusakan sarana sekolah melalui sistem yang terstruktur dan terpantau.</p>
                </div>

                <!-- Timeline -->
                <div class="relative">
                    <div class="timeline-line hidden lg:block"></div>

                    <div class="flex flex-wrap lg:flex-nowrap justify-center gap-4 lg:gap-2 relative z-10">
                        <!-- Step 1 -->
                        <div class="step w-full sm:w-[45%] lg:flex-1 text-center px-3 pb-6 group">
                            <div class="step-icon w-20 h-20 mx-auto mb-4 rounded-full bg-white shadow-lg border-2 border-teal-600 flex items-center justify-center group-hover:bg-teal-600 group-hover:border-teal-600 transition-colors duration-300">
                                <img src="../assets/icon/myicon/icon-7.svg" alt="Login Icon" class="w-17 h-17 transition-all duration-300 group-hover:brightness-0 group-hover:invert">
                            </div>
                            <h4 class="text-base font-bold text-teal-800 mb-2">Login ke Sistem</h4>
                            <p class="text-sm text-gray-500">Masuk ke sistem menggunakan akun yang telah terdaftar.</p>
                        </div>

                        <!-- Step 2 -->
                        <div class="step w-full sm:w-[45%] lg:flex-1 text-center px-3 pb-6 group">
                            <div class="step-icon w-20 h-20 mx-auto mb-4 rounded-full bg-white shadow-lg border-2 border-teal-600 flex items-center justify-center group-hover:bg-teal-600 group-hover:border-teal-600 transition-colors duration-300">
                                <img src="../assets/icon/myicon/icon-5.svg" alt="Login Icon" class="w-17 h-17 transition-all duration-300 group-hover:brightness-0 group-hover:invert">
                            </div>
                            <h4 class="text-base font-bold text-teal-800 mb-2">Mengisi Form Pengaduan</h4>
                            <p class="text-sm text-gray-500">Isi form pengaduan dengan detail kerusakan dan lokasi.</p>
                        </div>

                        <!-- Step 3 -->
                        <div class="step w-full sm:w-[45%] lg:flex-1 text-center px-3 pb-6 group">
                            <div class="step-icon w-20 h-20 mx-auto mb-4 rounded-full bg-white shadow-lg border-2 border-teal-600 flex items-center justify-center group-hover:bg-teal-600 group-hover:border-teal-600 transition-colors duration-300">
                                <img src="../assets/icon/myicon/icon-3.svg" alt="Login Icon" class="w-17 h-17 transition-all duration-300 group-hover:brightness-0 group-hover:invert">
                            </div>
                            <h4 class="text-base font-bold text-teal-800 mb-2">Admin Memproses</h4>
                            <p class="text-sm text-gray-500">Admin akan memverifikasi dan memproses laporan yang masuk.</p>
                        </div>

                        <!-- Step 4 -->
                        <div class="step w-full sm:w-[45%] lg:flex-1 text-center px-3 pb-6 group">
                            <div class="step-icon w-20 h-20 mx-auto mb-4 rounded-full bg-white shadow-lg border-2 border-teal-600 flex items-center justify-center group-hover:bg-teal-600 group-hover:border-teal-600 transition-colors duration-300">
                                <img src="../assets/icon/myicon/icon-6.svg" alt="Login Icon" class="w-17 h-17 transition-all duration-300 group-hover:brightness-0 group-hover:invert">
                            </div>
                            <h4 class="text-base font-bold text-teal-800 mb-2">Tanggapan Admin</h4>
                            <p class="text-sm text-gray-500">Admin memberikan tanggapan dan tindak lanjut atas laporan.</p>
                        </div>

                        <!-- Step 5 -->
                        <div class="step w-full sm:w-[45%] lg:flex-1 text-center px-3 pb-6 group">
                            <div class="step-icon w-20 h-20 mx-auto mb-4 rounded-full bg-white shadow-lg border-2 border-teal-600 flex items-center justify-center group-hover:bg-teal-600 group-hover:border-teal-600 transition-colors duration-300">
                                <img src="../assets/icon/myicon/icon-1.svg" alt="Login Icon" class="w-17 h-17 transition-all duration-300 group-hover:brightness-0 group-hover:invert">
                            </div>
                            <h4 class="text-base font-bold text-teal-800 mb-2">Pengaduan Selesai</h4>
                            <p class="text-sm text-gray-500">Pengaduan ditandai selesai setelah masalah ditangani.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========== CTA ========== -->
        <section class="py-28 text-center relative overflow-hidden animate-gentle-shake"
                style="background-image: url('../assets/images/cta-bg-1.png'); 
                        background-repeat: no-repeat; 
                        background-position: center center;
                        background-size: cover;">

            <div class="absolute inset-0 bg-white/60 z-1"></div>

            <div class="max-w-3xl mx-auto px-5 relative z-10">
                <h2 class="text-3xl md:text-4xl font-extrabold text-teal-800 leading-tight mb-4">
                    Mulai Laporkan <span class="text-teal-600">Sarana Sekolah</span> Sekarang
                </h2>
                <p class="text-lg text-gray-500 mb-10 max-w-xl mx-auto">
                    Laporkan masalah fasilitas sekolah dengan sistem yang cepat dan terintegrasi.
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="dashboard.php" class="btn-lift px-8 py-3 rounded-xl bg-teal-600 text-white font-bold text-lg shadow-lg shadow-teal-200 hover:bg-teal-700 transition-colors text-center transform hover:-translate-y-1 duration-300">
                        Dashboard
                    </a>
                </div>
            </div>
        </section>

        <!-- ========== FOOTER ========== -->
        <footer class="bg-slate-900 text-white pt-16 pb-8">
            <div class="max-w-6xl mx-auto px-5">
                <div class="flex flex-wrap justify-between gap-10 mb-12">
                    <!-- Brand -->
                    <div class="flex-1 min-w-[220px]">
                        <img class="w-auto h-20" src="../assets/images/logo-horizontal-white.png" alt="logo">
                        <p class="text-gray-400 text-sm leading-relaxed">Sistem Pengaduan Sarana Sekolah adalah platform untuk melaporkan kerusakan fasilitas sekolah secara digital.</p>
                    </div>

                    <!-- Sekolah -->
                    <div class="flex-1 min-w-[220px]">
                        <h3 class="footer-heading text-lg font-bold mb-5">Sekolah</h3>
                        <p class="text-gray-400 text-sm mb-2"><i class="fas fa-school text-teal-500 mr-2"></i>SMK Negeri 1 Cisarua</p>
                        <p class="text-gray-400 text-sm mb-2"><i class="fas fa-map-marker-alt text-teal-500 mr-2"></i>Jl. Kolonel Masturi, RT.04/RW.14, Jambudipa</p>
                        <p class="text-gray-400 text-sm mb-2"><i class="fas fa-phone text-teal-500 mr-2"></i>(022) 27013056</p>
                        <p class="text-gray-400 text-sm"><i class="fas fa-envelope text-teal-500 mr-2"></i>info@smkn1cisarua.sch.id</p>
                    </div>

                    <!-- Navigasi -->
                    <div class="flex-1 min-w-[220px]">
                        <h3 class="footer-heading text-lg font-bold mb-5">Navigasi</h3>
                        <p class="mb-2"><a href="#beranda" class="footer-link text-gray-400 text-sm">Beranda</a></p>
                        <p class="mb-2"><a href="#tentang" class="footer-link text-gray-400 text-sm">Tentang Aplikasi</a></p>
                        <p class="mb-2"><a href="#alur" class="footer-link text-gray-400 text-sm">Alur Pengaduan</a></p>
                    </div>
                </div>

                <!-- Copyright -->
                <div class="border-t border-slate-700 pt-6 text-center text-gray-500 text-sm">
                    &copy; 2025 SMK Negeri 1 Cisarua. Hak Cipta Dilindungi.
                </div>
            </div>
        </footer>

        <!-- ========== SCRIPT ========== -->

        <!-- SweetAlert2 JS (harus sebelum fungsi confirmLogout) -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <!-- Confirm Logout -->
        <script>
            function confirmLogout() {
                Swal.fire({
                    title: 'Yakin ingin logout?',
                    text: 'Anda akan keluar dari sesi admin.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#0d9488',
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

        <script>
            // --- Navbar shadow on scroll ---
            window.addEventListener('scroll', () => {
                const nav = document.getElementById('navbar');
                nav.classList.toggle('shadow-md', window.scrollY > 50);
                nav.classList.toggle('shadow-sm', window.scrollY <= 50);
            });

            // --- Hamburger toggle ---
            const hamburger     = document.getElementById('hamburger');
            const hamburgerIcon = document.getElementById('hamburger-icon');
            const mobileMenu    = document.getElementById('mobile-menu');

            hamburger.addEventListener('click', () => {
                mobileMenu.classList.toggle('open');
                const isOpen = mobileMenu.classList.contains('open');
                hamburgerIcon.className = isOpen ? 'fas fa-times' : 'fas fa-bars';
            });

            // Close mobile menu on link click
            document.querySelectorAll('.mobile-link').forEach(link => {
                link.addEventListener('click', () => {
                    mobileMenu.classList.remove('open');
                    hamburgerIcon.className = 'fas fa-bars';
                });
            });

            // --- Smooth scroll ---
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        window.scrollTo({ top: target.offsetTop - 64, behavior: 'smooth' });
                    }
                });
            });
        
            // --- Card scroll reveal ---
            function checkVisibility() {
                document.querySelectorAll('.card-anim').forEach(el => {
                    if (el.getBoundingClientRect().top <= window.innerHeight * 0.85) {
                        el.classList.add('visible');
                    }
                });
            }
            window.addEventListener('scroll', checkVisibility);
            window.addEventListener('load',   checkVisibility);
        </script>

        
    </body>
    </html>