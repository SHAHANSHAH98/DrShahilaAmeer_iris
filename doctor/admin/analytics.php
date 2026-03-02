<?php
require 'config.php';
check_login();

// Fetch aggregate data for intelligence dashboard
$total_views = $pdo->query("SELECT COUNT(*) FROM blog_views")->fetchColumn() ?: 0;
$total_engagements = $pdo->query("SELECT SUM(reaction_count + comment_count) FROM engagement_metrics")->fetchColumn() ?: 0;
$avg_scroll = $pdo->query("SELECT AVG(scroll_depth) FROM engagement_metrics")->fetchColumn() ?: 0;

// Top performing content
$top_content = $pdo->query("
    SELECT c.id, c.title, c.slug, 
           (SELECT COUNT(*) FROM blog_views v WHERE v.blog_id = c.id) as views,
           e.avg_read_time, e.scroll_depth 
    FROM contents c 
    LEFT JOIN engagement_metrics e ON c.id = e.blog_id 
    ORDER BY views DESC LIMIT 5
")->fetchAll();

// Location heatmap data
$loc_data = $pdo->query("
    SELECT l.city, COUNT(c.id) as post_count, 
           (SELECT COUNT(*) FROM blog_views v JOIN contents c2 ON v.blog_id = c2.id WHERE c2.location_id = l.id) as local_views 
    FROM locations l
    LEFT JOIN contents c ON c.location_id = l.id
    GROUP BY l.id, l.city
    ORDER BY local_views DESC LIMIT 5
")->fetchAll();

// Mock AI Insights
$insights = [
    "Content related to 'Women Tracking' is driving 40% more traffic this week.",
    "Users in Hyderabad have a 25% higher engagement rate on Medical Tips.",
    "Updating 'Best Diet Plans' with new FAQs could increase SEO rank by 2 positions."
];

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">Intelligence & Analytics <span
                class="badge bg-primary text-white ms-2" style="font-size:12px;">AI Powered</span></h2>
        <p class="text-muted mb-0">Deep dive into patient engagement and content performance natively driven by CMS
            intelligence.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Top KPI Cards -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 rounded-4"
            style="background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold text-primary mb-0">Total Reach</h6>
                <div class="p-2 bg-white text-primary rounded-circle shadow-sm"><i class="fas fa-eye"></i></div>
            </div>
            <h3 class="fw-bold text-dark mb-1"><?= number_format($total_views) ?></h3>
            <span class="badge bg-success"><i class="fas fa-arrow-up"></i> 12% vs last month</span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold text-muted mb-0">Active Engagements</h6>
                <div class="p-2 bg-light text-muted rounded-circle shadow-sm"><i class="fas fa-hand-pointer"></i></div>
            </div>
            <h3 class="fw-bold text-dark mb-1"><?= number_format($total_engagements) ?></h3>
            <span class="badge bg-primary"><i class="fas fa-comments"></i> Patient discussions & reactions</span>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm p-4 rounded-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-bold text-muted mb-0">Avg Read Depth</h6>
                <div class="p-2 bg-light text-muted rounded-circle shadow-sm"><i class="fas fa-book-reader"></i></div>
            </div>
            <h3 class="fw-bold text-dark mb-1"><?= round($avg_scroll) ?>%</h3>
            <span class="badge bg-warning text-dark"><i class="fas fa-chart-line"></i> Consistent scrolling</span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- AI Insights Panel -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom p-4">
                <h5 class="fw-bold mb-0"><i class="fas fa-brain text-primary me-2"></i> AI Content Insights</h5>
                <p class="small text-muted mb-0 mt-1">Automated analysis of current audience trends and SEO
                    opportunities.</p>
            </div>
            <div class="card-body p-4">
                <div class="list-group list-group-flush">
                    <?php foreach ($insights as $insight): ?>
                        <div class="list-group-item px-0 py-3 border-bottom d-flex align-items-start gap-3">
                            <div class="bg-primary-subtle text-primary p-2 rounded-circle mt-1 shadow-sm">
                                <i class="fas fa-lightbulb"></i>
                            </div>
                            <div>
                                <p class="mb-1 fw-bold text-dark"><?= htmlspecialchars($insight) ?></p>
                                <small class="text-muted">Generated by Content Intelligence Engine</small>
                            </div>
                            <button class="btn btn-sm btn-outline-primary rounded-pill ms-auto">Act Now</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- GEO Performance Heatmap (Tabular representation) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-4 h-100 bg-white">
            <div class="card-header bg-white border-bottom p-4">
                <h5 class="fw-bold mb-0"><i class="fas fa-map-marked-alt text-success me-2"></i> GEO Performance</h5>
            </div>
            <div class="card-body p-4 p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($loc_data as $loc): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center py-3">
                            <div class="d-flex align-items-center gap-2">
                                <i class="fas fa-map-marker-alt text-danger"></i>
                                <span class="fw-bold"><?= htmlspecialchars($loc['city'] ?: 'Global Context') ?></span>
                            </div>
                            <span
                                class="badge bg-light text-dark shadow-sm px-3 rounded-pill"><?= number_format($loc['local_views']) ?>
                                views</span>
                        </li>
                    <?php endforeach; ?>
                    <?php if (empty($loc_data)): ?>
                        <div class="text-center p-4">
                            <i class="fas fa-globe text-muted ms-2 fs-2 mb-2"></i>
                            <p class="text-muted small">No target locations configured yet.</p>
                        </div>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-4 mb-5">
    <div class="card-header bg-white border-bottom p-4 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0">Top Performing Articles</h5>
        <a href="contents.php" class="btn btn-sm btn-light border fw-bold rounded-pill">Manage Content</a>
    </div>
    <div class="table-responsive p-0 m-0">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light">
                <tr>
                    <th class="ps-4">Article Title</th>
                    <th>Views</th>
                    <th>Read Time (Avg)</th>
                    <th>Scroll Depth</th>
                    <th class="text-end pe-4">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($top_content as $content): ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-bold text-dark"><?= htmlspecialchars($content['title']) ?></div>
                            <a href="/doctor/blog/<?= $content['slug'] ?>" target="_blank"
                                class="text-muted x-small text-decoration-none"><i class="fas fa-external-link-alt"></i>
                                /blog/<?= $content['slug'] ?></a>
                        </td>
                        <td>
                            <span
                                class="badge bg-light text-dark px-2 border"><?= number_format($content['views']) ?></span>
                        </td>
                        <td>
                            <span class="fw-bold text-muted"><?= round($content['avg_read_time'] / 60, 1) ?> min</span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress shadow-none flex-grow-1" style="height: 6px; border-radius: 10px;">
                                    <div class="progress-bar <?= $content['scroll_depth'] > 70 ? 'bg-success' : 'bg-warning' ?>"
                                        role="progressbar" style="width: <?= $content['scroll_depth'] ?>%;"></div>
                                </div>
                                <small class="fw-bold x-small"><?= $content['scroll_depth'] ?>%</small>
                            </div>
                        </td>
                        <td class="text-end pe-4">
                            <a href="content_form.php?id=<?= $content['id'] ?? 0 ?>"
                                class="btn btn-sm btn-outline-primary rounded-pill px-3">Optimize</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($top_content)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted p-4">No engagement data available yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>