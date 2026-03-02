/**
 * Navbar Mobile Menu Functionality
 * Include this script on all pages that use navbar.html
 */

function initializeNavbarJS() {
    console.log('Navbar JS initialized');

    // Mobile menu toggle
    const hamburger = document.getElementById('hamburger');
    const sidebar = document.getElementById('mobileSidebar');
    const overlay = document.getElementById('sidebarOverlay');

    console.log('Hamburger:', hamburger);
    console.log('Sidebar:', sidebar);
    console.log('Overlay:', overlay);

    if (hamburger) {
        hamburger.addEventListener('click', function () {
            console.log('Hamburger clicked!');
            sidebar.classList.toggle('open');
            overlay.classList.toggle('active');
            this.classList.toggle('active');
            document.body.style.overflow = sidebar.classList.contains('open') ? 'hidden' : '';
        });
    }

    // Close sidebar when clicking overlay
    if (overlay) {
        overlay.addEventListener('click', function () {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            if (hamburger) hamburger.classList.remove('active');
            document.body.style.overflow = '';
        });
    }

    // Mobile dropdown toggle
    document.querySelectorAll('.mobile-sidebar .dropdown').forEach(dropdown => {
        dropdown.addEventListener('click', function (e) {
            e.stopPropagation();
            this.classList.toggle('open');
        });
    });

    // Close sidebar when clicking a menu link (not dropdown)
    document.querySelectorAll('.mobile-sidebar .nav-menu li a').forEach(link => {
        link.addEventListener('click', () => {
            if (!link.parentElement.classList.contains('dropdown')) {
                sidebar.classList.remove('open');
                overlay.classList.remove('active');
                if (hamburger) hamburger.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    });

    // Handle window resize
    window.addEventListener('resize', () => {
        if (window.innerWidth > 768) {
            sidebar.classList.remove('open');
            overlay.classList.remove('active');
            if (hamburger) hamburger.classList.remove('active');
            document.body.style.overflow = '';
        }
    });

    // Active link toggle based on current page
    const currentPath = window.location.pathname.split("/").pop();
    document.querySelectorAll('.nav-menu li a').forEach(link => {
        const linkPath = link.getAttribute('href');
        if (linkPath === currentPath) {
            link.classList.add('active');
        } else {
            link.classList.remove('active');
        }
    });
}

// Load navbar and initialize functionality
function loadNavbar() {
    console.log('Loading navbar...');
    fetch('/doctor/navbar.html')
        .then(response => response.text())

        .then(data => {
            console.log('Navbar HTML loaded successfully');
            document.getElementById('navbar-placeholder').innerHTML = data;
            // Initialize navbar JS after loading
            initializeNavbarJS();
        })
        .catch(error => console.error('Error loading the navbar:', error));
}

// Auto-load navbar when DOM is ready
if (typeof document !== 'undefined' && document.getElementById('navbar-placeholder')) {
    console.log('Navbar placeholder found, setting up DOMContentLoaded listener');
    document.addEventListener('DOMContentLoaded', loadNavbar);
} else {
    console.log('Navbar placeholder not found yet, will try on DOMContentLoaded');
    document.addEventListener('DOMContentLoaded', function () {
        if (document.getElementById('navbar-placeholder')) {
            loadNavbar();
        } else {
            console.error('Navbar placeholder still not found!');
        }
    });
}
