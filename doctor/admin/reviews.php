<?php
require 'config.php';
check_login();

// Handle Status Changes
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int) $_GET['id'];
    $action = $_GET['action'];
    $status = ($action == 'approve') ? 'approved' : (($action == 'reject') ? 'rejected' : 'pending');

    $stmt = $pdo->prepare("UPDATE blog_reviews SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    header("Location: reviews.php?msg=Review+" . ucfirst($status));
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM blog_reviews WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: reviews.php?msg=Review+Deleted");
    exit;
}

$reviews = $pdo->query("SELECT r.*, c.title as blog_title FROM blog_reviews r JOIN contents c ON r.blog_id = c.id ORDER BY r.created_at DESC LIMIT 50")->fetchAll();

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">Patient Reviews</h2>
        <p class="text-muted">Moderate and manage blog review submissions.</p>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['msg']) ?><button type="button"
            class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="table-card p-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Reviewer</th>
                    <th>Blog Post</th>
                    <th>Review Content</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reviews as $r): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center">
                                <div
                                    style="width: 40px; height: 40px; background: rgba(16, 128, 162, 0.1); color: #1080a2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-right: 12px; font-weight: 700;">
                                    <?= strtoupper(substr($r['name'], 0, 1)) ?>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($r['name']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($r['email']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="text-truncate" style="max-width: 150px;"
                                title="<?= htmlspecialchars($r['blog_title']) ?>">
                                <i class="fas fa-link me-1 text-primary small"></i>
                                <small class="fw-medium"><?= htmlspecialchars($r['blog_title']) ?></small>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex flex-column">
                                <?php if ($r['rating']): ?>
                                    <div class="text-warning mb-1" style="font-size: 10px;">
                                        <?php for ($i = 1; $i <= 5; $i++)
                                            echo ($i <= $r['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>'); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="small fw-bold text-dark mb-1"><?= htmlspecialchars($r['review_title']) ?></div>
                                <div class="text-muted" style="font-size: 12px; line-height: 1.4;">
                                    <?= strlen($r['review_message']) > 80 ? substr(htmlspecialchars($r['review_message']), 0, 80) . '...' : htmlspecialchars($r['review_message']) ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php
                            $s_bg = $r['status'] == 'approved' ? 'rgba(72, 187, 120, 0.1)' : ($r['status'] == 'rejected' ? 'rgba(229, 62, 62, 0.1)' : 'rgba(237, 137, 54, 0.1)');
                            $s_color = $r['status'] == 'approved' ? '#48bb78' : ($r['status'] == 'rejected' ? '#e53e3e' : '#ed8936');
                            ?>
                            <span class="status-badge" style="background: <?= $s_bg ?>; color: <?= $s_color ?>;">
                                <i class="fas fa-circle me-1" style="font-size: 8px;"></i>
                                <?= ucfirst($r['status']) ?>
                            </span>
                        </td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button class="btn btn-action btn-view shadow-none" type="button" data-bs-toggle="dropdown"
                                    aria-expanded="false" data-bs-boundary="viewport">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0"
                                    style="border-radius: 12px; font-size: 14px; padding: 10px; min-width: 180px;">
                                    <li class="dropdown-header"
                                        style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #cbd5e0;">
                                        Review Status</li>
                                    <?php if ($r['status'] != 'approved'): ?>
                                        <li><a class="dropdown-item py-2"
                                                href="reviews.php?action=approve&id=<?= $r['id'] ?>"><i
                                                    class="fas fa-check-circle me-2 text-success"></i> Approve</a></li>
                                    <?php endif; ?>
                                    <?php if ($r['status'] != 'rejected'): ?>
                                        <li><a class="dropdown-item py-2 text-danger"
                                                href="reviews.php?action=reject&id=<?= $r['id'] ?>"><i
                                                    class="fas fa-times-circle me-2"></i> Reject</a></li>
                                    <?php endif; ?>

                                    <li>
                                        <hr class="dropdown-divider">
                                    </li>
                                    <li class="dropdown-header"
                                        style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #cbd5e0;">
                                        Manage</li>
                                    <li><a class="dropdown-item py-2" href="review_form.php?id=<?= $r['id'] ?>"><i
                                                class="fas fa-edit me-2 text-primary"></i> Edit Review</a></li>
                                    <li><a class="dropdown-item py-2 text-danger" href="reviews.php?delete=<?= $r['id'] ?>"
                                            onclick="return confirm('Delete this review permanently?')"><i
                                                class="fas fa-trash-alt me-2"></i> Delete Permanently</a></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($reviews)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5">
                            <div class="mb-3" style="font-size: 40px; color: #e2e8f0;"><i class="fas fa-comment-slash"></i>
                            </div>
                            <h5 class="text-muted">No patient reviews yet.</h5>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require 'footer.php'; ?>