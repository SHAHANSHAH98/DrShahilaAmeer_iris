<?php
require 'config.php';
check_login();

$blog_id = isset($_GET['blog_id']) ? (int)$_GET['blog_id'] : 0;
$blog_title = "All FAQs";

if ($blog_id) {
    $stmt = $pdo->prepare("SELECT title FROM contents WHERE id = ?");
    $stmt->execute([$blog_id]);
    $blog_title = "FAQs for: " . $stmt->fetchColumn();
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed");
    }

    if ($_POST['action'] == 'save') {
        $id = (int)$_POST['id'];
        $b_id = (int)$_POST['blog_id'];
        $q = trim($_POST['question']);
        $a = trim($_POST['answer']);
        $sort = (int)$_POST['sort_order'];
        $status = $_POST['status'];

        if ($id) {
            $stmt = $pdo->prepare("UPDATE faqs SET question = ?, answer = ?, sort_order = ?, status = ? WHERE id = ?");
            $stmt->execute([$q, $a, $sort, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO faqs (blog_id, question, answer, sort_order, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$b_id, $q, $a, $sort, $status]);
        }
        header("Location: faqs.php?blog_id=$b_id&msg=Saved");
        exit;
    }

    if ($_POST['action'] == 'delete') {
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM faqs WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: faqs.php?blog_id=$blog_id&msg=Deleted");
        exit;
    }
}

// Fetch FAQs
if ($blog_id) {
    $stmt = $pdo->prepare("SELECT * FROM faqs WHERE blog_id = ? ORDER BY sort_order ASC");
    $stmt->execute([$blog_id]);
} else {
    $stmt = $pdo->query("SELECT f.*, c.title as blog_title FROM faqs f JOIN contents c ON f.blog_id = c.id ORDER BY f.created_at DESC");
}
$faqs = $stmt->fetchAll();

// Fetch blogs for dropdown
$blogs = $pdo->query("SELECT id, title FROM contents ORDER BY title ASC")->fetchAll();

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;"><?= htmlspecialchars($blog_title) ?></h2>
        <p class="text-muted">Manage frequently asked questions for your medical articles.</p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#faqModal" onclick="clearForm()">
        <i class="fas fa-plus me-2"></i> Add New FAQ
    </button>
</div>

<?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show"><?= htmlspecialchars($_GET['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="table-card p-0">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Question</th>
                    <?php if (!$blog_id): ?><th>Article</th><?php endif; ?>
                    <th>Order</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($faqs as $row): ?>
                <tr>
                    <td>
                        <div class="fw-bold text-dark"><?= htmlspecialchars($row['question']) ?></div>
                        <small class="text-muted"><?= htmlspecialchars(substr(strip_tags($row['answer']), 0, 60)) ?>...</small>
                    </td>
                    <?php if (!$blog_id): ?>
                    <td><small><?= htmlspecialchars($row['blog_title']) ?></small></td>
                    <?php endif; ?>
                    <td><?= $row['sort_order'] ?></td>
                    <td>
                        <span class="badge <?= $row['status'] == 'active' ? 'bg-success' : 'bg-secondary' ?>">
                            <?= ucfirst($row['status']) ?>
                        </span>
                    </td>
                    <td class="text-end">
                        <button class="btn btn-sm btn-light border" onclick='editFaq(<?= json_encode($row) ?>)'>
                            <i class="fas fa-edit"></i>
                        </button>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this FAQ?')">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-light border text-danger">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($faqs)): ?>
                <tr><td colspan="5" class="text-center py-5 text-muted">No FAQs found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- FAQ Modal -->
<div class="modal fade" id="faqModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content shadow-lg border-0">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="faq_id" value="">
            
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">FAQ Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-bold">Target Article</label>
                    <select name="blog_id" id="modal_blog_id" class="form-select" required>
                        <option value="">-- Select Article --</option>
                        <?php foreach ($blogs as $b): ?>
                        <option value="<?= $b['id'] ?>" <?= $blog_id == $b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Question</label>
                    <input type="text" name="question" id="modal_question" class="form-control" placeholder="e.g., Is this treatment safe during pregnancy?" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Answer</label>
                    <textarea name="answer" id="modal_answer" class="form-control" rows="5" required></textarea>
                </div>
                <div class="row">
                    <div class="col-6">
                        <label class="form-label fw-bold">Sort Order</label>
                        <input type="number" name="sort_order" id="modal_sort" class="form-control" value="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" id="modal_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Save FAQ</button>
            </div>
        </form>
    </div>
</div>

<script>
function clearForm() {
    document.getElementById('faq_id').value = '';
    document.getElementById('modal_question').value = '';
    document.getElementById('modal_answer').value = '';
    document.getElementById('modal_sort').value = '0';
    document.getElementById('modal_status').value = 'active';
}

function editFaq(faq) {
    document.getElementById('faq_id').value = faq.id;
    document.getElementById('modal_blog_id').value = faq.blog_id;
    document.getElementById('modal_question').value = faq.question;
    document.getElementById('modal_answer').value = faq.answer;
    document.getElementById('modal_sort').value = faq.sort_order;
    document.getElementById('modal_status').value = faq.status;
    new bootstrap.Modal(document.getElementById('faqModal')).show();
}
</script>

<?php require 'footer.php'; ?>
