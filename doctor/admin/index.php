<?php
require 'config.php';
check_login();

// Fetch counts
$contentCount = $pdo->query("SELECT COUNT(*) FROM contents")->fetchColumn();
$reviewCount = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
$appointmentCount = $pdo->query("SELECT COUNT(*) FROM appointments")->fetchColumn();
$pendingAppt = $pdo->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn();

// Fetch recent
$recentAppointments = $pdo->query("SELECT * FROM appointments ORDER BY created_at DESC LIMIT 5")->fetchAll();

require 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div style="flex: 1; min-width: 250px;">
        <h2 style="font-weight: 800; color: #2d3748; margin: 0; font-size: calc(1.3rem + 0.6vw);">Dashboard Overview</h2>
        <p class="text-muted mb-0" style="font-weight: 500;">Welcome back! Here's what's happening today.</p>
    </div>
    <div>
        <a href="appointments.php" class="btn btn-primary shadow-sm" style="border-radius: 10px; padding: 10px 22px; font-weight: 600;">
            <i class="fas fa-plus me-2"></i> New Appointment
        </a>
    </div>
</div>

<div class="row g-4 mb-5">
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(16, 128, 162, 0.1); color: #1080a2;">
                <i class="fas fa-file-signature"></i>
            </div>
            <div class="stat-info">
                <h3><?= $contentCount ?></h3>
                <p>Blog Articles</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(72, 187, 120, 0.1); color: #48bb78;">
                <i class="fas fa-star"></i>
            </div>
            <div class="stat-info">
                <h3><?= $reviewCount ?></h3>
                <p>Patient Reviews</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(66, 153, 225, 0.1); color: #4299e1;">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div class="stat-info">
                <h3><?= $appointmentCount ?></h3>
                <p>Total Bookings</p>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background: rgba(237, 137, 54, 0.1); color: #ed8936;">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-info">
                <h3><?= $pendingAppt ?></h3>
                <p>Pending Requests</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="table-card p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 style="font-weight: 700; margin: 0; color: #2d3748;">
                    <i class="fas fa-history me-2 text-primary"></i> Recent Appointments
                </h5>
                <a href="appointments.php" class="btn btn-sm btn-light" style="font-weight: 600;">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Patient Name</th>
                            <th>Service Date</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recentAppointments as $appt): ?>
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div style="width: 32px; height: 32px; background: #edf2f7; border-radius: 8px; display: flex; align-items: center; justify-content: center; margin-right: 12px; font-weight: 700; font-size: 12px; color: #4a5568;">
                                        <?= strtoupper(substr($appt['name'], 0, 1)) ?>
                                    </div>
                                    <span style="font-weight: 600; color: #2d3748;"><?= htmlspecialchars($appt['name']) ?></span>
                                </div>
                            </td>
                            <td><span style="font-weight: 500; color: #4a5568;"><?= htmlspecialchars($appt['appointment_date']) ?></span></td>
                            <td>
                                <span class="status-badge" style="background: <?= $appt['status'] == 'pending' ? 'rgba(237, 137, 54, 0.1)' : ($appt['status'] == 'completed' ? 'rgba(72, 187, 120, 0.1)' : 'rgba(229, 62, 62, 0.1)') ?>; color: <?= $appt['status'] == 'pending' ? '#ed8936' : ($appt['status'] == 'completed' ? '#48bb78' : '#e53e3e') ?>;">
                                    <?= ucfirst($appt['status']) ?>
                                </span>
                            </td>
                            <td><small class="text-muted"><?= date('M d, H:i', strtotime($appt['created_at'])) ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($recentAppointments)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No recent appointment requests</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card p-4 h-100" style="border-radius: 15px; border: none; box-shadow: var(--card-shadow); background: linear-gradient(135deg, #1080a2 0%, #084c61 100%); color: white;">
            <h5 style="font-weight: 700; margin-bottom: 20px;">System Status</h5>
            <div class="mb-4">
                <div class="d-flex justify-content-between mb-2">
                    <small>Server Health</small>
                    <small>Optimum</small>
                </div>
                <div class="progress" style="height: 6px; background: rgba(255,255,255,0.2);">
                    <div class="progress-bar bg-white" style="width: 95%;"></div>
                </div>
            </div>
            <div class="mb-4">
                <div class="d-flex justify-content-between mb-2">
                    <small>Database Sync</small>
                    <small>Live</small>
                </div>
                <div class="progress" style="height: 6px; background: rgba(255,255,255,0.2);">
                    <div class="progress-bar" style="width: 100%; background: #48bb78;"></div>
                </div>
            </div>
            <div style="background: rgba(255,255,255,0.1); padding: 15px; border-radius: 10px; margin-top: auto;">
                <p style="font-size: 13px; margin: 0; opacity: 0.9;">
                    <i class="fas fa-info-circle me-2"></i> All systems are running smoothly. Your connection is secured with SSL.
                </p>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mt-2 mb-4">
    <!-- Engagement Intelligence -->
    <div class="col-lg-8">
        <div class="table-card p-3 p-md-4">
            <h5 class="fw-bold mb-4"><i class="fas fa-brain text-primary me-2"></i> Content Engagement Intelligence</h5>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Article</th>
                            <th>Read Time</th>
                            <th>Reactions</th>
                            <th>Score</th>
                            <th>AI Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $metrics_stmt = $pdo->query("SELECT m.*, c.title FROM engagement_metrics m JOIN contents c ON m.blog_id = c.id ORDER BY (m.reaction_count + m.comment_count) DESC LIMIT 5");
                        while ($m = $metrics_stmt->fetch()):
                        ?>
                        <tr>
                            <td class="small fw-bold"><?= htmlspecialchars($m['title']) ?></td>
                            <td><?= $m['avg_read_time'] ?>s</td>
                            <td><?= $m['reaction_count'] ?></td>
                            <td><span class="badge bg-primary-subtle text-primary"><?= ($m['reaction_count'] * 10) + ($m['avg_read_time'] / 2) ?></span></td>
                            <td>
                                <?php if ($m['reaction_count'] > 5): ?>
                                    <span class="text-primary small"><i class="fas fa-link me-1"></i> Add CTA</span>
                                <?php else: ?>
                                    <span class="text-warning small"><i class="fas fa-magic me-1"></i> Boost SEO</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if ($metrics_stmt->rowCount() == 0): ?>
                            <tr><td colspan="5" class="text-center py-4 text-muted small">No engagement data collected yet.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Automation Triggers -->
    <div class="col-lg-4">
        <div class="table-card p-3 p-md-4 h-100">
            <h5 class="fw-bold mb-4"><i class="fas fa-bolt text-warning me-2"></i> Intelligence Logs</h5>
            <div class="automation-logs">
                <?php
                $auto_stmt = $pdo->query("SELECT * FROM automation_logs ORDER BY created_at DESC LIMIT 5");
                while ($a = $auto_stmt->fetch()):
                ?>
                <div class="mb-3 pb-3 border-bottom">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fw-bold small"><?= htmlspecialchars($a['event_type']) ?></span>
                        <span class="text-muted" style="font-size: 10px;"><?= date('H:i', strtotime($a['created_at'])) ?></span>
                    </div>
                    <p class="mb-0 text-muted small" style="line-height: 1.2;"><?= htmlspecialchars($a['action_taken']) ?></p>
                </div>
                <?php endwhile; ?>
                <?php if ($auto_stmt->rowCount() == 0): ?>
                    <p class="text-center text-muted py-5 small italic">No automation triggers recorded.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php require 'footer.php'; ?>

