<?php
require 'config.php';
check_login();

// Handle Moderation Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed");
    }

    $id = (int)$_POST['id'];
    $action = $_POST['action'];

    if ($action == 'approve') {
        $stmt = $pdo->prepare("UPDATE comments SET status = 'approved' WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($action == 'reject') {
        $stmt = $pdo->prepare("UPDATE comments SET status = 'rejected' WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
        $stmt->execute([$id]);
    } elseif ($action == 'reply') {
        $reply_text = trim($_POST['reply_text']);
        $blog_id = (int)$_POST['blog_id'];
        
        // Fetch admin details
        $admin_stmt = $pdo->prepare("SELECT username, email FROM admins WHERE id = ?");
        $admin_stmt->execute([$_SESSION['admin_id']]);
        $admin = $admin_stmt->fetch();

        $stmt = $pdo->prepare("INSERT INTO comments (blog_id, parent_id, name, email, comment, status, is_doctor) VALUES (?, ?, ?, ?, ?, 'approved', 1)");
        $stmt->execute([$blog_id, $id, "Dr. " . $admin['username'], $admin['email'], $reply_text]);
    }
    header("Location: comments.php?msg=" . ucfirst($action) . "d+successfully");
    exit;
}

// Fetch Comments
$status_filter = $_GET['status'] ?? 'pending';
$stmt = $pdo->prepare("SELECT c.*, b.title as blog_title FROM comments c JOIN contents b ON c.blog_id = b.id WHERE c.status = ? AND c.is_doctor = 0 ORDER BY c.created_at DESC");
$stmt->execute([$status_filter]);
$comments = $stmt->fetchAll();

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">Comment Moderation</h2>
        <p class="text-muted">Manage patient questions and community engagement.</p>
    </div>
    <div class="btn-group shadow-sm">
        <a href="?status=pending" class="btn btn-<?= $status_filter == 'pending' ? 'primary' : 'light' ?>">Pending</a>
        <a href="?status=approved" class="btn btn-<?= $status_filter == 'approved' ? 'primary' : 'light' ?>">Approved</a>
        <a href="?status=rejected" class="btn btn-<?= $status_filter == 'rejected' ? 'primary' : 'light' ?>">Rejected</a>
    </div>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="row">
    <?php foreach ($comments as $row): ?>
    <div class="col-12 mb-3">
        <div class="table-card p-4">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="d-flex align-items-center gap-3">
                    <div style="width: 45px; height: 45px; border-radius: 50%; background: #edf2f7; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #1080a2;">
                        <?= strtoupper(substr($row['name'], 0, 1)) ?>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold"><?= htmlspecialchars($row['name']) ?> <small class="text-muted fw-normal ms-2"><?= htmlspecialchars($row['email']) ?></small></h6>
                        <small class="text-muted"><i class="far fa-clock me-1"></i> <?= date('M d, Y H:i', strtotime($row['created_at'])) ?> on <strong><?= htmlspecialchars($row['blog_title']) ?></strong></small>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <?php if ($row['status'] == 'pending'): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-sm btn-success px-3"><i class="fas fa-check me-1"></i> Approve</button>
                        </form>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn btn-sm btn-outline-danger px-3"><i class="fas fa-times me-1"></i> Reject</button>
                        </form>
                    <?php endif; ?>
                    
                    <?php if ($row['status'] == 'approved'): ?>
                        <button class="btn btn-sm btn-primary px-3" onclick="showReplyModal(<?= $row['id'] ?>, <?= $row['blog_id'] ?>)"><i class="fas fa-reply me-1"></i> Reply</button>
                    <?php endif; ?>

                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this comment permanentely?')">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm btn-light text-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </div>
            </div>
            <div class="p-3 bg-light rounded-3 text-dark mb-0 italic" style="border-left: 4px solid #1080a2;">
                "<?= nl2br(htmlspecialchars($row['comment'])) ?>"
            </div>
            
            <?php
            // Check for existing doctor replies
            $reply_stmt = $pdo->prepare("SELECT * FROM comments WHERE parent_id = ? AND is_doctor = 1");
            $reply_stmt->execute([$row['id']]);
            $replies = $reply_stmt->fetchAll();
            foreach ($replies as $reply):
            ?>
            <div class="ms-5 mt-3 p-3 border-start border-3 border-success bg-white rounded shadow-sm">
                <div class="d-flex justify-content-between">
                    <small class="fw-bold text-success"><i class="fas fa-user-md me-1"></i> Doctor's Response:</small>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="id" value="<?= $reply['id'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <button type="submit" class="btn btn-sm text-muted p-0"><i class="fas fa-trash scale-75"></i></button>
                    </form>
                </div>
                <div class="mt-1"><?= nl2br(htmlspecialchars($reply['comment'])) ?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($comments)): ?>
    <div class="col-12 text-center py-5">
        <div class="display-1 text-light mb-3"><i class="far fa-comments"></i></div>
        <h4 class="text-muted">No <?= $status_filter ?> comments found.</h4>
    </div>
    <?php endif; ?>
</div>

<!-- Reply Modal -->
<div class="modal fade" id="replyModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content border-0 shadow">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="id" id="reply_parent_id">
            <input type="hidden" name="blog_id" id="reply_blog_id">
            <input type="hidden" name="action" value="reply">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Reply to Patient</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <textarea name="reply_text" class="form-control" rows="5" placeholder="Write your professional response..." required></textarea>
            </div>
            <div class="modal-footer border-0">
                <button type="submit" class="btn btn-primary px-4 fw-bold">Post Response</button>
            </div>
        </form>
    </div>
</div>

<script>
function showReplyModal(parentId, blogId) {
    document.getElementById('reply_parent_id').value = parentId;
    document.getElementById('reply_blog_id').value = blogId;
    new bootstrap.Modal(document.getElementById('replyModal')).show();
}
</script>

<?php require 'footer.php'; ?>
