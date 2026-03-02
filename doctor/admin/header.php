<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dr. Shahila Ameer - CMS Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css">
</head>

<body>

    <div class="d-flex dashboard-wrapper">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="logo-icon">
                    <i class="fas fa-stethoscope"></i>
                </div>
                <h4>STCMS</h4>
            </div>

            <div class="sidebar-menu">
                <!-- MAIN MENU -->
                <div class="menu-label">Main Menu</div>
                <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                    <i class="fas fa-th-large"></i> Dashboard
                </a>
                <a href="ai_tools.php" class="<?= basename($_SERVER['PHP_SELF']) == 'ai_tools.php' ? 'active' : '' ?>">
                    <i class="fas fa-wand-magic-sparkles text-warning"></i> AI Content Assistant
                </a>

                <!-- MANAGEMENT -->
                <div class="menu-label">Management</div>
                <a href="analytics.php"
                    class="<?= basename($_SERVER['PHP_SELF']) == 'analytics.php' ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i> Intelligence & Analytics
                </a>
                <a href="contents.php"
                    class="<?= (basename($_SERVER['PHP_SELF']) == 'contents.php' || basename($_SERVER['PHP_SELF']) == 'content_form.php') ? 'active' : '' ?>">
                    <i class="fas fa-file-medical"></i> Manage Blogs
                </a>
                <a href="appointments.php"
                    class="<?= basename($_SERVER['PHP_SELF']) == 'appointments.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar-check"></i> Appointments
                </a>
                <a href="reviews.php" class="<?= basename($_SERVER['PHP_SELF']) == 'reviews.php' ? 'active' : '' ?>">
                    <i class="fas fa-comment-dots"></i> Manage Reviews
                </a>

                <!-- ENGAGEMENT -->
                <div class="menu-label">Engagement</div>
                <a href="faqs.php" class="<?= basename($_SERVER['PHP_SELF']) == 'faqs.php' ? 'active' : '' ?>">
                    <i class="fas fa-question-circle"></i> Blog FAQs
                </a>
                <a href="comments.php" class="<?= basename($_SERVER['PHP_SELF']) == 'comments.php' ? 'active' : '' ?>">
                    <i class="fas fa-shield-halved"></i> Moderation
                </a>
                <a href="subscribers.php"
                    class="<?= basename($_SERVER['PHP_SELF']) == 'subscribers.php' ? 'active' : '' ?>">
                    <i class="fas fa-envelope-open-text"></i> Subscribers
                </a>

                <!-- GEO SEO & LOCAL -->
                <div class="menu-label">Local SEO</div>
                <a href="locations.php"
                    class="<?= basename($_SERVER['PHP_SELF']) == 'locations.php' ? 'active' : '' ?>">
                    <i class="fas fa-location-dot"></i> Clinic Locations
                </a>
                <a href="location_pages.php"
                    class="<?= basename($_SERVER['PHP_SELF']) == 'location_pages.php' ? 'active' : '' ?>">
                    <i class="fas fa-earth-asia"></i> City Pages
                </a>

                <!-- SETTINGS -->
                <div class="menu-label">Admin Settings</div>
                <a href="profile.php" class="<?= basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-gear"></i> My Profile
                </a>
                <a href="logout.php" class="text-danger-link mt-4">
                    <i class="fas fa-sign-out-alt"></i> Sign Out
                </a>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <main class="main-wrapper">
            <header class="top-navbar">
                <div class="d-flex align-items-center">
                    <button id="sidebarToggle" class="btn btn-light d-md-none me-3">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="search-bar d-none d-md-block">
                        <span class="text-muted"><i class="fas fa-shield-alt me-2 text-primary"></i> CMS Administration
                            Panel</span>
                    </div>
                </div>
                <div class="user-profile d-flex align-items-center gap-3">
                    <div class="text-end d-none d-sm-block">
                        <div style="font-weight: 700; color: #2d3748; line-height: 1;">
                            <?= isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Administrator' ?>
                        </div>
                        <small style="color: #718096;">Online</small>
                    </div>
                    <div
                        style="width: 40px; height: 40px; background: #e2e8f0; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #1080a2; font-weight: bold;">
                        <?= isset($_SESSION['username']) ? strtoupper(substr($_SESSION['username'], 0, 1)) : 'A' ?>
                    </div>
                </div>
            </header>

            <script>
                document.getElementById('sidebarToggle')?.addEventListener('click', function () {
                    document.querySelector('.sidebar')?.classList.toggle('active');
                });
            </script>

            <div class="page-content">