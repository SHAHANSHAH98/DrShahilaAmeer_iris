<?php
require 'config.php';
check_login();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$content = [
    'title' => '',
    'description' => '',
    'category' => 'general',
    'media_type' => 'none',
    'media_path' => '',
    'seo_title' => '',
    'meta_description' => '',
    'focus_keyword' => '',
    'slug' => '',
    'canonical_url' => '',
    'robots' => 'index',
    'og_image' => '',
    'published_at' => date('Y-m-d H:i'),
    'status' => 'published'
];

if ($id) {
    $stmt = $pdo->prepare("SELECT * FROM contents WHERE id = ?");
    $stmt->execute([$id]);
    $content = $stmt->fetch();
    if (!$content) {
        die("Content not found");
    }
}

function generate_slug($title, $pdo, $current_id = 0)
{
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');

    $temp_slug = $slug;
    $count = 1;
    while (true) {
        $stmt = $pdo->prepare("SELECT id FROM contents WHERE slug = ? AND id != ?");
        $stmt->execute([$temp_slug, $current_id]);
        if (!$stmt->fetch()) {
            return $temp_slug;
        }
        $temp_slug = $slug . '-' . $count;
        $count++;
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF token validation failed.");
    }

    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $category = $_POST['category'] ?? 'general';
    $media_type = $_POST['media_type'] ?? 'none';
    $media_path = $content['media_path'];

    // SEO Fields
    $seo_title = trim($_POST['seo_title']) ?: substr($title, 0, 60);
    $meta_description = trim($_POST['meta_description']);
    $focus_keyword = trim($_POST['focus_keyword']);
    $slug = trim($_POST['slug']);
    $canonical_url = trim($_POST['canonical_url']);
    $robots = $_POST['robots'] ?? 'index';
    $status = $_POST['status'] ?? 'published';
    $published_at = $_POST['scheduled_at'] ?: date('Y-m-d H:i:s');

    // Auto-generate slug if empty
    if (empty($slug)) {
        $slug = generate_slug($title, $pdo, $id);
    } else {
        // Sanitize manual slug
        $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $slug)));
        // Check uniqueness
        $stmt = $pdo->prepare("SELECT id FROM contents WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $id]);
        if ($stmt->fetch()) {
            $error = "The slug '$slug' is already in use. Please choose another one.";
        }
    }

    if (isset($_FILES['media_file']) && $_FILES['media_file']['error'] == UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'video/mp4', 'video/webm'];
        $file_type = mime_content_type($_FILES['media_file']['tmp_name']);

        if (in_array($file_type, $allowed_types)) {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }
            $ext = pathinfo($_FILES['media_file']['name'], PATHINFO_EXTENSION);
            $new_name = uniqid() . '.' . $ext;
            $destination = 'uploads/' . $new_name;

            if (move_uploaded_file($_FILES['media_file']['tmp_name'], $destination)) {
                $media_path = $destination;

                if (strpos($file_type, 'image/') === 0) {
                    $media_type = 'image';
                } elseif (strpos($file_type, 'video/') === 0) {
                    $media_type = 'video';
                }
            } else {
                $error = "Failed to upload file.";
            }
        } else {
            $error = "File type not allowed. Please upload JPG, PNG, GIF, WEBP, MP4, or WEBM.";
        }
    }

    if (!$error) {
        $og_image = ($media_type == 'image') ? $media_path : '';
        $location_id = !empty($_POST['location_id']) ? (int) $_POST['location_id'] : null;

        if ($id) {
            $sql = "UPDATE contents SET 
                    location_id = ?, title = ?, description = ?, category = ?, media_type = ?, media_path = ?,
                    seo_title = ?, meta_description = ?, focus_keyword = ?, slug = ?,
                    canonical_url = ?, robots = ?, og_image = ?, published_at = ?, status = ?
                    WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $location_id,
                $title,
                $description,
                $category,
                $media_type,
                $media_path,
                $seo_title,
                $meta_description,
                $focus_keyword,
                $slug,
                $canonical_url,
                $robots,
                $og_image,
                $published_at,
                $status,
                $id
            ]);
            $blog_id = $id;
        } else {
            $sql = "INSERT INTO contents (
                    location_id, title, description, category, media_type, media_path,
                    seo_title, meta_description, focus_keyword, slug,
                    canonical_url, robots, og_image, published_at, status
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                $location_id,
                $title,
                $description,
                $category,
                $media_type,
                $media_path,
                $seo_title,
                $meta_description,
                $focus_keyword,
                $slug,
                $canonical_url,
                $robots,
                $og_image,
                $published_at,
                $status
            ]);
            $blog_id = $pdo->lastInsertId();
        }

        // SAVE MODULAR SECTIONS
        if ($blog_id) {
            $pdo->prepare("DELETE FROM blog_sections WHERE blog_id = ?")->execute([$blog_id]);
            if (!empty($_POST['sec_type'])) {
                $stmt_insert = $pdo->prepare("INSERT INTO blog_sections (blog_id, section_type, section_title, section_content, sort_order) VALUES (?, ?, ?, ?, ?)");
                foreach ($_POST['sec_type'] as $index => $type) {
                    $stmt_insert->execute([
                        $blog_id,
                        $type,
                        $_POST['sec_heading'][$index] ?? '',
                        $_POST['sec_content'][$index] ?? '',
                        (int) ($_POST['sec_sort'][$index] ?? $index)
                    ]);
                }
            }
        }

        header("Location: contents.php?msg=Article+saved+successfully");
        exit;

    }

}

require 'header.php';
?>

<style>
    .nav-tabs-custom {
        border-bottom: 2px solid #edf2f7;
        margin-bottom: 20px;
    }

    .nav-tabs-custom .nav-link {
        border: none;
        font-weight: 600;
        color: #718096;
        padding: 12px 20px;
        margin-right: 5px;
        border-radius: 8px 8px 0 0;
    }

    .nav-tabs-custom .nav-link.active {
        color: #1080a2;
        background: #f0f9ff;
        border-bottom: 2px solid #1080a2;
    }

    .seo-preview-card {
        background: #fff;
        border: 1px solid #dfe1e5;
        border-radius: 8px;
        padding: 15px;
        margin-top: 15px;
        max-width: 600px;
    }

    .seo-preview-title {
        color: #1a0dab;
        font-size: 18px;
        line-height: 1.2;
        margin-bottom: 3px;
        cursor: pointer;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .seo-preview-link {
        color: #006621;
        font-size: 14px;
        line-height: 1.3;
        margin-bottom: 3px;
    }

    .seo-preview-desc {
        color: #4d5156;
        font-size: 14px;
        line-height: 1.58;
    }

    .char-counter {
        font-size: 12px;
        margin-top: 5px;
        text-align: right;
    }

    .char-counter.text-danger {
        color: #e53e3e !important;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">
            <?= $id ? 'Edit Health Article' : 'Compose New Article' ?></h2>
        <p class="text-muted">
            <?= $id ? 'Modify your medical insight and optimize for SEO.' : 'Share a new insight and find your audience via SEO.' ?>
        </p>
    </div>
    <a href="contents.php" class="btn btn-light shadow-sm" style="border-radius: 10px; padding: 10px 20px;">
        <i class="fas fa-arrow-left me-2"></i> Back to List
    </a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger shadow-sm border-0 mb-4"><i class="fas fa-exclamation-triangle me-2"></i>
        <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data" id="contentForm">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <div class="row">
        <div class="col-lg-8">
            <ul class="nav nav-tabs nav-tabs-custom" id="articleTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="content-tab" data-bs-toggle="tab" data-bs-target="#content-sec"
                        type="button" role="tab"><i class="fas fa-edit me-2"></i> Content</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="seo-tab" data-bs-toggle="tab" data-bs-target="#seo-sec" type="button"
                        role="tab"><i class="fas fa-search me-2"></i> SEO Settings</button>
                </li>
            </ul>

            <div class="tab-content" id="articleTabsContent">
                <!-- Content Section -->
                <div class="tab-pane fade show active" id="content-sec" role="tabpanel">
                    <div class="table-card p-4">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Article Title</label>
                            <input type="text" name="title" id="articleTitle" class="form-control form-control-lg"
                                value="<?= htmlspecialchars($content['title'] ?? '') ?>"
                                placeholder="e.g., Understanding Pregnancy Nutrition" required>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Category</label>
                                <select name="category" class="form-select">
                                    <option value="general" <?= ($content['category'] ?? '') == 'general' ? 'selected' : '' ?>>General Health</option>
                                    <option value="pregnancy" <?= ($content['category'] ?? '') == 'pregnancy' ? 'selected' : '' ?>>Pregnancy Care</option>
                                    <option value="gynecology" <?= ($content['category'] ?? '') == 'gynecology' ? 'selected' : '' ?>>Gynecology</option>
                                    <option value="pcos" <?= ($content['category'] ?? '') == 'pcos' ? 'selected' : '' ?>>
                                        PCOS Awareness</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Slug / Permalink</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted">blog/</span>
                                    <input type="text" name="slug" id="articleSlug" class="form-control"
                                        value="<?= htmlspecialchars($content['slug'] ?? '') ?>"
                                        placeholder="auto-generated-slug">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Target Location (GEO)</label>
                                <select name="location_id" class="form-select">
                                    <option value="">-- Global / No City --</option>
                                    <?php
                                    $loc_stmt2 = $pdo->query("SELECT id, city FROM locations WHERE status = 'active'");
                                    while ($loc = $loc_stmt2->fetch()) {
                                        $selected = ($content['location_id'] == $loc['id']) ? 'selected' : '';
                                        echo "<option value='{$loc['id']}' $selected>{$loc['city']}</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>


                        <!-- Content Section Builder -->
                        <div class="mb-4 d-flex justify-content-between align-items-center">
                            <label class="form-label fw-bold">Article Sections (Modular Content)</label>
                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill"
                                onclick="addSection()">
                                <i class="fas fa-plus me-1"></i> Add Block
                            </button>
                        </div>

                        <div id="sections-container" class="mb-4">
                            <?php
                            if ($id) {
                                $stmt_sec = $pdo->prepare("SELECT * FROM blog_sections WHERE blog_id = ? ORDER BY sort_order ASC");
                                $stmt_sec->execute([$id]);
                                $found_secs = $stmt_sec->fetchAll();
                                foreach ($found_secs as $sec):
                                    ?>
                                    <div class="section-block p-4 border rounded-4 mb-3 bg-light shadow-sm position-relative">
                                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3"
                                            onclick="this.parentElement.remove()"></button>
                                        <div class="row g-3">
                                            <div class="col-md-3">
                                                <select name="sec_type[]"
                                                    class="form-select form-select-sm mb-2 fw-bold text-primary">
                                                    <option value="text" <?= $sec['section_type'] == 'text' ? 'selected' : '' ?>>
                                                        Text Block</option>
                                                    <option value="tip" <?= $sec['section_type'] == 'tip' ? 'selected' : '' ?>>
                                                        Clinical Tip</option>
                                                    <option value="faq" <?= $sec['section_type'] == 'faq' ? 'selected' : '' ?>>
                                                        Inline FAQ</option>
                                                    <option value="image" <?= $sec['section_type'] == 'image' ? 'selected' : '' ?>>
                                                        Image Block</option>
                                                    <option value="video" <?= $sec['section_type'] == 'video' ? 'selected' : '' ?>>
                                                        Video Block</option>
                                                </select>
                                                <input type="number" name="sec_sort[]" class="form-control form-control-sm"
                                                    value="<?= $sec['sort_order'] ?>" placeholder="Order">
                                            </div>
                                            <div class="col-md-9">
                                                <input type="text" name="sec_heading[]"
                                                    class="form-control form-control-sm mb-2 fw-bold"
                                                    value="<?= htmlspecialchars($sec['section_title']) ?>"
                                                    placeholder="Heading (e.g. Symptoms)">
                                                <textarea name="sec_content[]" class="form-control" rows="4"
                                                    placeholder="Enter content for this section..."><?= htmlspecialchars($sec['section_content']) ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach;
                            } ?>
                        </div>

                        <div class="mb-4 pt-4 border-top">
                            <label class="form-label fw-bold text-muted">Original Content Description (Legacy)</label>
                            <textarea name="description" class="form-control" rows="8"
                                placeholder="Legacy content if any..."><?= htmlspecialchars($content['description'] ?? '') ?></textarea>
                        </div>

                        <div class="mb-4 p-4"
                            style="background: #f7fafc; border-radius: 12px; border: 2px dashed #e2e8f0;">
                            <label class="form-label fw-bold"><i class="fas fa-cloud-upload-alt me-2 text-primary"></i>
                                Featured Media (Primary Image/Video)</label>
                            <input type="file" name="media_file" class="form-control" accept="image/*,video/*">
                        </div>
                        <input type="hidden" name="media_type" value="<?= htmlspecialchars($content['media_type']) ?>">
                    </div>
                </div>

                <script>
                    function addSection() {
                        const container = document.getElementById('sections-container');
                        const div = document.createElement('div');
                        div.className = 'section-block p-4 border rounded-4 mb-3 bg-light shadow-sm position-relative';
                        div.innerHTML = `
                        <button type="button" class="btn-close position-absolute top-0 end-0 m-3" onclick="this.parentElement.remove()"></button>
                        <div class="row g-3">
                            <div class="col-md-3">
                                <select name="sec_type[]" class="form-select form-select-sm mb-2 fw-bold text-primary">
                                    <option value="text">Text Block</option>
                                    <option value="tip">Clinical Tip</option>
                                    <option value="faq">Inline FAQ</option>
                                    <option value="image">Image Block</option>
                                    <option value="video">Video Block</option>
                                </select>
                                <input type="number" name="sec_sort[]" class="form-control form-control-sm" value="${container.childElementCount}" placeholder="Order">
                            </div>
                            <div class="col-md-9">
                                <input type="text" name="sec_heading[]" class="form-control form-control-sm mb-2 fw-bold" placeholder="Heading (Optional)">
                                <textarea name="sec_content[]" class="form-control" rows="4" placeholder="Enter content for this section..."></textarea>
                            </div>
                        </div>
                    `;
                        container.appendChild(div);
                    }
                </script>


                <!-- SEO Section -->
                <div class="tab-pane fade" id="seo-sec" role="tabpanel">
                    <div class="table-card p-4">
                        <div class="mb-4">
                            <label class="form-label fw-bold">SEO Title</label>
                            <input type="text" name="seo_title" id="seoTitle" class="form-control"
                                value="<?= htmlspecialchars($content['seo_title'] ?? '') ?>" maxlength="60">
                            <div class="char-counter" id="seoTitleCounter">0 / 60</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Meta Description</label>
                            <textarea name="meta_description" id="seoDesc" class="form-control" rows="3"
                                maxlength="160"><?= htmlspecialchars($content['meta_description'] ?? '') ?></textarea>
                            <div class="char-counter" id="seoDescCounter">0 / 160</div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Focus Keyword</label>
                                <input type="text" name="focus_keyword" id="focusKeyword" class="form-control"
                                    value="<?= htmlspecialchars($content['focus_keyword'] ?? '') ?>"
                                    placeholder="e.g., pregnancy health">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Canonical URL</label>
                                <input type="url" name="canonical_url" class="form-control"
                                    value="<?= htmlspecialchars($content['canonical_url'] ?? '') ?>"
                                    placeholder="https://yoursite.com/blog/slug">
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold">Robots Policy</label>
                            <div class="d-flex gap-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="robots" id="robotsIndex"
                                        value="index" <?= ($content['robots'] == 'index') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="robotsIndex">Index (Allow Search
                                        Engines)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="robots" id="robotsNoIndex"
                                        value="noindex" <?= ($content['robots'] == 'noindex') ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="robotsNoIndex">No-Index (Hide from
                                        Search)</label>
                                </div>
                            </div>
                        </div>

                        <div class="card p-3 bg-light border-0 mb-4">
                            <h6 class="fw-bold mb-3"><i class="fas fa-microscope text-primary me-2"></i> Real-time SEO
                                Analysis</h6>
                            <div id="seo-analysis-results" class="small">
                                <div class="d-flex justify-content-between mb-2"><span>Title Length:</span> <span
                                        id="score-title">-</span></div>
                                <div class="d-flex justify-content-between mb-2"><span>Keyword Density:</span> <span
                                        id="score-keyword">-</span></div>
                                <div class="d-flex justify-content-between mb-2"><span>Headings:</span> <span
                                        id="score-headings">-</span></div>
                                <div class="d-flex justify-content-between"><span>Readability:</span> <span
                                        id="score-readability">-</span></div>
                            </div>
                        </div>

                        <h5 class="mt-4 mb-3 fw-bold"><i class="fab fa-google text-primary me-2"></i> Search Engine
                            Result Preview</h5>
                        <div class="seo-preview-card shadow-sm">
                            <div class="seo-preview-link">example.com › blog › <span
                                    id="previewSlug"><?= $content['slug'] ?: 'your-slug' ?></span></div>
                            <div class="seo-preview-title" id="previewTitle">
                                <?= $content['seo_title'] ?: ($content['title'] ?: 'Article Title Displayed Here') ?>
                            </div>
                            <div class="seo-preview-desc" id="previewDesc">
                                <?= $content['meta_description'] ?: 'Your meta description will appear here to attract clicks from search engine result pages.' ?>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="col-lg-4">
            <div class="card p-4 shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <h5 class="fw-bold mb-4"><i class="fas fa-paper-plane text-primary me-2"></i> Publishing</h5>

                <div class="mb-3">
                    <label class="form-label fw-bold">Status</label>
                    <select name="status" class="form-select">
                        <option value="draft" <?= $content['status'] == 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="published" <?= $content['status'] == 'published' ? 'selected' : '' ?>>Published
                        </option>
                        <option value="scheduled" <?= $content['status'] == 'scheduled' ? 'selected' : '' ?>>Scheduled
                        </option>
                        <option value="archived" <?= $content['status'] == 'archived' ? 'selected' : '' ?>>Archived
                        </option>
                    </select>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-bold">Publish/Schedule Date</label>
                    <input type="datetime-local" name="scheduled_at" class="form-control"
                        value="<?= date('Y-m-d\TH:i', strtotime($content['published_at'])) ?>">
                    <small class="text-muted mt-1 d-block">Will only show on frontend if date is past.</small>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold" style="border-radius: 12px;">
                    <i class="fas fa-save me-2"></i> <?= $id ? 'Update Changes' : 'Publish Now' ?>
                </button>
            </div>

            <div class="card p-4 shadow-sm border-0 mb-4" style="border-radius: 15px;">
                <h5 class="fw-bold mb-3"><i class="fas fa-link text-primary me-2"></i> Internal Linking</h5>
                <div id="linking-suggestions" class="small">
                    <?php
                    if ($content['focus_keyword']) {
                        $keyword = '%' . $content['focus_keyword'] . '%';
                        $suggest_stmt = $pdo->prepare("SELECT title, slug FROM contents WHERE (title LIKE ? OR focus_keyword LIKE ?) AND id != ? LIMIT 3");
                        $suggest_stmt->execute([$keyword, $keyword, $id]);
                        $suggestions = $suggest_stmt->fetchAll();

                        if ($suggestions) {
                            echo "<p class='text-muted mb-2'>Suggested links for '{$content['focus_keyword']}':</p>";
                            foreach ($suggestions as $s) {
                                echo "<div class='mb-2 border-bottom pb-1'>";
                                echo "<a href='#' class='text-decoration-none' onclick=\"copyLink('blog/{$s['slug']}')\"><i class='fas fa-plus-circle me-1'></i> " . htmlspecialchars($s['title']) . "</a>";
                                echo "</div>";
                            }
                        } else {
                            echo "<p class='text-muted small italic'>No specific suggestions found. Try adding a focus keyword.</p>";
                        }
                    } else {
                        echo "<p class='text-muted small'>Enter a focus keyword to get suggestions.</p>";
                    }
                    ?>
                </div>
                <script>
                    function copyLink(url) {
                        const fullUrl = window.location.origin + '/doctor/' + url;
                        navigator.clipboard.writeText(fullUrl);
                        alert('Link copied to clipboard! You can now paste it into your content.');
                    }
                </script>
            </div>

            <?php if ($id): ?>
                <div class="card p-4 shadow-sm border-0 mb-4" style="border-radius: 15px; background: #f0f9ff;">
                    <h5 class="fw-bold mb-3"><i class="fas fa-question-circle text-primary me-2"></i> Q&A / FAQs</h5>
                    <p class="small text-muted">Manage the FAQs specifically for this medical article.</p>
                    <a href="faqs.php?blog_id=<?= $id ?>" class="btn btn-outline-primary btn-sm w-100 fw-bold">
                        <i class="fas fa-external-link-alt me-2"></i> Manage FAQs
                    </a>
                </div>
            <?php endif; ?>

            <div class="card p-4 shadow-sm border-0" style="border-radius: 15px;">
                <h5 class="fw-bold mb-3"><i class="fas fa-eye text-primary me-2"></i> Media Preview</h5>
                <?php if ($content['media_path']): ?>
                    <div class="mb-4 shadow-sm" style="border-radius: 12px; overflow: hidden; border: 1px solid #edf2f7;">
                        <?php if ($content['media_type'] == 'image'): ?>
                            <img src="<?= htmlspecialchars($content['media_path']) ?>" alt="Preview"
                                style="width: 100%; height: auto; display: block;">
                        <?php elseif ($content['media_type'] == 'video'): ?>
                            <video style="width: 100%;" controls>
                                <source src="<?= htmlspecialchars($content['media_path']) ?>" type="video/mp4">
                            </video>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="py-5 text-center bg-light rounded-3 border-2 border-dashed">
                        <i class="fas fa-images text-muted mb-2" style="font-size: 32px;"></i>
                        <p class="text-muted small">No media uploaded</p>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const titleInput = document.getElementById('articleTitle');
        const slugInput = document.getElementById('articleSlug');
        const seoTitleInput = document.getElementById('seoTitle');
        const seoDescInput = document.getElementById('seoDesc');

        const previewTitle = document.getElementById('previewTitle');
        const previewSlug = document.getElementById('previewSlug');
        const previewDesc = document.getElementById('previewDesc');

        const titleCounter = document.getElementById('seoTitleCounter');
        const descCounter = document.getElementById('seoDescCounter');

        function updateCounters() {
            // SEO Title
            const titleLen = seoTitleInput.value.length;
            titleCounter.textContent = titleLen + ' / 60';
            titleCounter.className = 'char-counter ' + (titleLen > 60 ? 'text-danger' : '');
            previewTitle.textContent = seoTitleInput.value || (titleInput.value || 'Article Title Displayed Here');

            // SEO Desc
            const descLen = seoDescInput.value.length;
            descCounter.textContent = descLen + ' / 160';
            descCounter.className = 'char-counter ' + (descLen > 160 ? 'text-danger' : '');
            previewDesc.textContent = seoDescInput.value || 'Your meta description will appear here to attract clicks from search engine result pages.';

            runSEOAnalyzer();
        }

        function runSEOAnalyzer() {
            const title = seoTitleInput.value;
            const body = document.querySelector('textarea[name="description"]').value;
            const keyword = document.getElementById('focusKeyword').value.toLowerCase();

            // Title Score
            const scoreTitle = document.getElementById('score-title');
            if (title.length >= 30 && title.length <= 60) {
                scoreTitle.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Good</span>';
            } else {
                scoreTitle.innerHTML = '<span class="text-warning"><i class="fas fa-exclamation-circle"></i> Aim for 30-60 chars</span>';
            }

            // Keyword Density
            const scoreKeyword = document.getElementById('score-keyword');
            if (keyword && body) {
                const count = (body.toLowerCase().match(new RegExp(keyword, "g")) || []).length;
                const density = (count / body.split(" ").length) * 100;
                scoreKeyword.innerHTML = count > 0 ? `<span class="text-success"><i class="fas fa-check-circle"></i> Found ${count} times (${density.toFixed(1)}%)</span>` : '<span class="text-danger"><i class="fas fa-times-circle"></i> Not found in content</span>';
            }

            // Heading Score
            const scoreHeadings = document.getElementById('score-headings');
            const h2Count = (body.match(/h2/g) || []).length;
            scoreHeadings.innerHTML = h2Count > 0 ? `<span class="text-success"><i class="fas fa-check-circle"></i> Proper structure</span>` : '<span class="text-warning"><i class="fas fa-exclamation-circle"></i> Add H2 subheadings</span>';

            // simple Readability
            document.getElementById('score-readability').innerHTML = body.length > 500 ? '<span class="text-success">Good depth</span>' : '<span class="text-warning">Too brief</span>';
        }


        titleInput.addEventListener('input', function () {
            if (!slugInput.value || <?= $id ? 'false' : 'true' ?>) {
                const slug = this.value.toLowerCase()
                    .replace(/[^a-z0-9]+/g, '-')
                    .replace(/^-+|-+$/g, '');
                slugInput.value = slug;
                previewSlug.textContent = slug || 'your-slug';
            }
            updateCounters();
        });

        slugInput.addEventListener('input', function () {
            previewSlug.textContent = this.value || 'your-slug';
        });

        seoTitleInput.addEventListener('input', updateCounters);
        seoDescInput.addEventListener('input', updateCounters);

        // Init counters
        updateCounters();
    });
</script>

<?php require 'footer.php'; ?>