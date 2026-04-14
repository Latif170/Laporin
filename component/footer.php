<?php
// File: user/footer.php
// Footer lengkap dengan HTML footer dan semua script
?>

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

<!-- Semua Script yang dibutuhkan -->
<script>
    // Mobile Menu Toggle (untuk sidebar di dashboard)
    const menuToggle = document.getElementById('menuToggle');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar = document.getElementById('sidebar');
    const menuOverlay = document.getElementById('menuOverlay');

    if (menuToggle) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.remove('mobile-menu-closed');
            sidebar.classList.add('mobile-menu-open');
            menuOverlay.classList.remove('hidden');
        });
    }

    if (closeSidebar) {
        closeSidebar.addEventListener('click', () => {
            sidebar.classList.remove('mobile-menu-open');
            sidebar.classList.add('mobile-menu-closed');
            menuOverlay.classList.add('hidden');
        });
    }

    if (menuOverlay) {
        menuOverlay.addEventListener('click', () => {
            sidebar.classList.remove('mobile-menu-open');
            sidebar.classList.add('mobile-menu-closed');
            menuOverlay.classList.add('hidden');
        });
    }

    // Profile Dropdown Toggle (untuk dashboard)
    const profileBtn = document.getElementById('profileBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    if (profileBtn) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('hidden');
        });
    }

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
        if (profileBtn && !profileBtn.contains(e.target)) {
            profileDropdown.classList.add('hidden');
        }
    });

    // Navbar shadow on scroll (untuk index_login.php)
    window.addEventListener('scroll', () => {
        const nav = document.getElementById('navbar');
        if (nav) {
            nav.classList.toggle('shadow-md', window.scrollY > 50);
            nav.classList.toggle('shadow-sm', window.scrollY <= 50);
        }
    });

    // Hamburger menu toggle (untuk index_login.php)
    const hamburger = document.getElementById('hamburger');
    const hamburgerIcon = document.getElementById('hamburger-icon');
    const mobileMenu = document.getElementById('mobile-menu');

    if (hamburger) {
        hamburger.addEventListener('click', () => {
            mobileMenu.classList.toggle('open');
            const isOpen = mobileMenu.classList.contains('open');
            if (hamburgerIcon) {
                hamburgerIcon.className = isOpen ? 'fas fa-times' : 'fas fa-bars';
            }
        });
    }

    // Close mobile menu on link click
    document.querySelectorAll('.mobile-link').forEach(link => {
        link.addEventListener('click', () => {
            if (mobileMenu) {
                mobileMenu.classList.remove('open');
                if (hamburgerIcon) {
                    hamburgerIcon.className = 'fas fa-bars';
                }
            }
        });
    });

    // Smooth scroll untuk anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                window.scrollTo({ 
                    top: target.offsetTop - 64, 
                    behavior: 'smooth' 
                });
            }
        });
    });

    // Card scroll reveal animation
    function checkVisibility() {
        document.querySelectorAll('.card-anim').forEach(el => {
            if (el.getBoundingClientRect().top <= window.innerHeight * 0.85) {
                el.classList.add('visible');
            }
        });
    }
    window.addEventListener('scroll', checkVisibility);
    window.addEventListener('load', checkVisibility);

    // Prevent page cache on back button
    window.addEventListener("pageshow", function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });
</script>

<!-- Tambahkan CSS untuk footer jika diperlukan -->
<style>
    /* Footer heading bar */
    .footer-heading { 
        position: relative; 
        padding-bottom: 10px; 
    }
    .footer-heading::after {
        content: '';
        position: absolute;
        left: 0; 
        bottom: 0;
        width: 40px; 
        height: 2px;
        background-color: #0d9488;
    }

    /* Footer link hover */
    .footer-link { 
        transition: color 0.2s, padding-left 0.2s; 
    }
    .footer-link:hover { 
        color: #14b8a6; 
        padding-left: 6px; 
    }
</style>

</body>
</html>