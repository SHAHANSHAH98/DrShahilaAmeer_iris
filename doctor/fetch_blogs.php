<?php
require 'admin/config.php';

$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 6;
$category = isset($_GET['category']) ? $_GET['category'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Base query for published posts
$query = "SELECT * FROM contents WHERE status = 'published' AND published_at <= NOW()";
$params = [];

if ($category !== 'all') {
    $query .= " AND category = ?";
    $params[] = $category;
}

if ($search !== '') {
    $query .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY published_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$blogs = $stmt->fetchAll();

foreach ($blogs as $blog) {
    ?>
    <article class="blog-card" data-category="<?= htmlspecialchars($blog['category']) ?>">
        <div class="card-img">
            <?php if ($blog['media_type'] == 'image' && $blog['media_path']): ?>
                <img src="/doctor/admin/<?= htmlspecialchars($blog['media_path']) ?>" alt="<?= htmlspecialchars($blog['title']) ?>" loading="lazy">
            <?php elseif ($blog['media_type'] == 'video'): ?>
                <video style="width:100%; height:100%; object-fit:cover;" muted>
                     <source src="/doctor/admin/<?= htmlspecialchars($blog['media_path']) ?>" type="video/mp4">
                </video>
                <div class="play-overlay"><i class="fas fa-play"></i></div>
            <?php else: ?>
                <div style="background:#f7fafc; width:100%; height:200px; display:flex; align-items:center; justify-content:center; color:#cbd5e0;"><i class="fas fa-file-alt fa-2x"></i></div>
            <?php endif; ?>
            <span class="category-tag"><?= ucfirst(htmlspecialchars($blog['category'])) ?></span>
        </div>
        <div class="card-content">
            <div class="card-meta"><?= date('M d, Y', strtotime($blog['published_at'])) ?></div>
            <h3><a href="/doctor/blog/<?= htmlspecialchars($blog['slug']) ?>" style="text-decoration: none; color: inherit;"><?= htmlspecialchars($blog['title']) ?></a></h3>
            <p><?= htmlspecialchars(substr(strip_tags($blog['description']), 0, 100)) ?>...</p>
            <div class="card-footer">
                <span><i class="fas fa-user-md me-1 text-primary"></i> Dr. Shahila Ameer</span>
                <a href="/doctor/blog/<?= htmlspecialchars($blog['slug']) ?>" class="read-more">Read More</a>
            </div>
        </div>
    </article>
    <?php
}
?>
