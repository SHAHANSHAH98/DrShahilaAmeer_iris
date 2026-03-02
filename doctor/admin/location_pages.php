<?php
require 'config.php';
check_login();

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed");
    }

    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'];

    if ($action == 'save') {
        $location_id = (int)$_POST['location_id'];
        $page_title = trim($_POST['page_title']);
        $slug = trim($_POST['slug']);
        $meta_title = trim($_POST['meta_title']) ?: substr($page_title, 0, 60);
        $meta_description = trim($_POST['meta_description']);
        $content = trim($_POST['content']);
        $status = $_POST['status'] ?? 'published';

        // Auto-generate slug if empty
        if (empty($slug)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $page_title)));
        }

        if ($id) {
            $stmt = $pdo->prepare("UPDATE location_pages SET location_id=?, page_title=?, slug=?, meta_title=?, meta_description=?, content=?, status=? WHERE id=?");
            $stmt->execute([$location_id, $page_title, $slug, $meta_title, $meta_description, $content, $status, $id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO location_pages (location_id, page_title, slug, meta_title, meta_description, content, status) VALUES (?,?,?,?,?,?,?)");
            $stmt->execute([$location_id, $page_title, $slug, $meta_title, $meta_description, $content, $status]);
        }
        header("Location: location_pages.php?msg=Page+Saved");
        exit;
    }

    if ($action == 'delete') {
        $stmt = $pdo->prepare("DELETE FROM location_pages WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: location_pages.php?msg=Page+Deleted");
        exit;
    }
}

$pages = $pdo->query("SELECT p.*, l.city FROM location_pages p JOIN locations l ON p.location_id = l.id ORDER BY p.id DESC")->fetchAll();
$locations = $pdo->query("SELECT id, clinic_name, city FROM locations WHERE status = 'active'")->fetchAll();

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">Local Landing Pages</h2>
        <p class="text-muted">Create SEO-optimized pages for city-based searches (Geo-Targeting).</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#pageModal" onclick="clearPageForm()">
        <i class="fas fa-plus me-2"></i> Create Landing Page
    </button>
</div>

<div class="table-card p-0 overflow-hidden">
    <table class="table table-hover align-middle mb-0">
        <thead class="bg-light">
            <tr>
                <th>Page Title & Slug</th>
                <th>Target City</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pages as $p): ?>
            <tr>
                <td>
                    <div class="fw-bold"><?= htmlspecialchars($p['page_title']) ?></div>
                    <small class="text-muted">/<?= htmlspecialchars($p['slug']) ?></small>
                </td>
                <td><span class="badge bg-info-subtle text-info"><?= htmlspecialchars($p['city']) ?></span></td>
                <td><span class="badge <?= $p['status'] == 'published' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst($p['status']) ?></span></td>
                <td class="text-end">
                    <a href="/doctor/<?= $p['slug'] ?>" target="_blank" class="btn btn-sm btn-light border"><i class="fas fa-eye text-primary"></i></a>
                    <button class="btn btn-sm btn-light border" onclick='editPage(<?= json_encode($p) ?>)'><i class="fas fa-edit"></i></button>
                    <form method="POST" class="d-inline" onsubmit="return confirm('Delete this landing page?')">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-light border text-danger"><i class="fas fa-trash"></i></button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($pages)): ?>
            <tr><td colspan="4" class="text-center py-5 text-muted">No landing pages created yet.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Page Modal -->
<div class="modal fade" id="pageModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <form method="POST" class="modal-content border-0 shadow-lg">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" id="page_id">
            
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Landing Page Builder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label class="form-label fw-bold">Page Title (H1)</label>
                            <input type="text" name="page_title" id="p_title" class="form-control form-control-lg" placeholder="e.g., Best Gynecologist in Hyderabad" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-bold">Landing Page Content (Rich Text / HTML)</label>
                            <textarea name="content" id="p_content" class="form-control" rows="12" required></textarea>
                            <small class="text-muted">Use <h2> and <h3> tags for better local SEO structure.</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card p-3 bg-light border-0">
                            <h6 class="fw-bold mb-3 border-bottom pb-2">GEO Settings</h6>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Associate with Clinic</label>
                                <select name="location_id" id="p_loc" class="form-select" required>
                                    <option value="">-- Select Location --</option>
                                    <?php foreach ($locations as $l): ?>
                                    <option value="<?= $l['id'] ?>"><?= htmlspecialchars($l['clinic_name']) ?> (<?= htmlspecialchars($l['city']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">URL Slug</label>
                                <input type="text" name="slug" id="p_slug" class="form-control" placeholder="best-dentist-hyderabad">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Meta Title</label>
                                <input type="text" name="meta_title" id="p_meta_t" class="form-control" maxlength="60">
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Meta Description</label>
                                <textarea name="meta_description" id="p_meta_d" class="form-control" rows="3" maxlength="160"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label fw-bold">Status</label>
                                <select name="status" id="p_status" class="form-select">
                                    <option value="published">Published</option>
                                    <option value="draft">Draft</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4 fw-bold">Publish Local Page</button>
            </div>
        </form>
    </div>
</div>

<script>
function clearPageForm() {
    document.getElementById('page_id').value = '';
    document.getElementById('p_title').value = '';
    document.getElementById('p_slug').value = '';
    document.getElementById('p_content').value = '';
    document.getElementById('p_meta_t').value = '';
    document.getElementById('p_meta_d').value = '';
    document.getElementById('p_loc').value = '';
}

function editPage(p) {
    document.getElementById('page_id').value = p.id;
    document.getElementById('p_title').value = p.page_title;
    document.getElementById('p_slug').value = p.slug;
    document.getElementById('p_content').value = p.content;
    document.getElementById('p_meta_t').value = p.meta_title;
    document.getElementById('p_meta_d').value = p.meta_description;
    document.getElementById('p_loc').value = p.location_id;
    document.getElementById('p_status').value = p.status;
    new bootstrap.Modal(document.getElementById('pageModal')).show();
}
</script>

<?php require 'footer.php'; ?>
