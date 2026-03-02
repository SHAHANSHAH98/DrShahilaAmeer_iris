<?php
require 'config.php';
check_login();

$stmt = $pdo->query("SELECT * FROM contents ORDER BY published_at DESC");
$contents = $stmt->fetchAll();

function getStatusBadge($status, $published_at) {
    $now = date('Y-m-d H:i:s');
    if ($status == 'scheduled' && $published_at > $now) {
        return '<span class="badge bg-info text-white"><i class="fas fa-clock me-1"></i> Scheduled</span>';
    }
    if ($status == 'scheduled' && $published_at <= $now) {
        return '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Published</span>';
    }
    switch ($status) {
        case 'draft': return '<span class="badge bg-secondary"><i class="fas fa-edit me-1"></i> Draft</span>';
        case 'published': return '<span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Published</span>';
        case 'archived': return '<span class="badge bg-danger"><i class="fas fa-archive me-1"></i> Archived</span>';
        default: return '<span class="badge bg-dark">' . ucfirst($status) . '</span>';
    }
}

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">Manage Blog Articles</h2>
        <p class="text-muted">Create, edit and optimize health insights for patients.</p>
    </div>
    <a href="content_form.php" class="btn btn-primary shadow-sm" style="border-radius: 10px; padding: 10px 20px;">
        <i class="fas fa-plus me-2"></i> Create Article
    </a>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success shadow-sm alert-dismissible fade show" role="alert">
        <i class="fas fa-check-circle me-2"></i> <?= htmlspecialchars($_GET['msg']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Article Details</th>
                    <th>Category</th>
                    <th>Status</th>
                    <th>Published At</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($contents as $row): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div style="width: 50px; height: 50px; background: #f7fafc; border-radius: 8px; overflow: hidden; margin-right: 15px; border: 1px solid #edf2f7;">
                                <?php if ($row['media_type'] == 'image' && $row['media_path']): ?>
                                    <img src="<?= htmlspecialchars($row['media_path']) ?>" alt="thumbnail" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php elseif ($row['media_type'] == 'video'): ?>
                                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #1080a2; background: rgba(16, 128, 162, 0.1);">
                                        <i class="fas fa-video"></i>
                                    </div>
                                <?php else: ?>
                                    <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #cbd5e0;">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div style="font-weight: 700; color: #2d3748;"><?= htmlspecialchars($row['title']) ?></div>
                                <small class="text-muted">/blog/<?= htmlspecialchars($row['slug']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="status-badge" style="background: rgba(16, 128, 162, 0.1); color: #1080a2; font-size: 12px;">
                            <?= ucfirst(htmlspecialchars($row['category'] ?? 'General')) ?>
                        </span>
                    </td>
                    <td>
                        <?= getStatusBadge($row['status'], $row['published_at']) ?>
                    </td>
                    <td>
                        <span class="text-muted" style="font-size: 14px;">
                            <?= date('M d, Y', strtotime($row['published_at'])) ?><br>
                            <small><?= date('H:i', strtotime($row['published_at'])) ?></small>
                        </span>
                    </td>
                    <td class="text-end">
                        <a href="../blog/<?= $row['slug'] ?>" target="_blank" class="btn btn-action btn-view" title="View Public Post" style="background: #f0f9ff; color: #1080a2;">
                            <i class="fas fa-external-link-alt"></i>
                        </a>
                        <a href="content_form.php?id=<?= $row['id'] ?>" class="btn btn-action btn-view" title="Edit Article">
                            <i class="fas fa-pen"></i>
                        </a>
                        <a href="content_delete.php?id=<?= $row['id'] ?>" class="btn btn-action btn-delete" title="Delete Article" onclick="return confirm('Delete this article? This action cannot be undone.')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($contents) == 0): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="mb-3" style="font-size: 40px; color: #e2e8f0;"><i class="fas fa-folder-open"></i></div>
                            <h5 style="color: #4a5568;">No articles found</h5>
                            <p class="text-muted">Start by creating your first health article.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>
