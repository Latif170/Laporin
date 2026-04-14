document.addEventListener('DOMContentLoaded', function () {

    // Mobile Menu Toggle
    const menuToggle   = document.getElementById('menuToggle');
    const closeSidebar = document.getElementById('closeSidebar');
    const sidebar      = document.getElementById('sidebar');
    const menuOverlay  = document.getElementById('menuOverlay');

    if (menuToggle && sidebar && menuOverlay) {
        menuToggle.addEventListener('click', () => {
            sidebar.classList.remove('mobile-menu-closed');
            sidebar.classList.add('mobile-menu-open');
            menuOverlay.classList.remove('hidden');
        });
    }

    if (closeSidebar && sidebar && menuOverlay) {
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

    // Profile Dropdown Toggle
    const profileBtn      = document.getElementById('profileBtn');
    const profileDropdown = document.getElementById('profileDropdown');

    if (profileBtn && profileDropdown) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileDropdown.classList.toggle('hidden');
        });

        document.addEventListener('click', (e) => {
            if (!profileBtn.contains(e.target) && !profileDropdown.contains(e.target)) {
                profileDropdown.classList.add('hidden');
            }
        });
    }

    // Prevent page cache on back button
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            window.location.reload();
        }
    });

});