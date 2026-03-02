<?php
require 'config.php';
check_login();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$review = ['name' => '', 'rating' => 5, 'review_title' => '', 'review_message' => ''];

if ($id) {
    // Note: This form is now aligned with the blog_reviews table used in reviews.php
    $stmt = $pdo->prepare("SELECT * FROM blog_reviews WHERE id = ?");
    $stmt->execute([$id]);
    $review = $stmt->fetch();
    if (!$review) {
        die("Review not found");
    }
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $rating = (int) $_POST['rating'];
    $review_title = trim($_POST['review_title']);
    $review_message = trim($_POST['review_message']);

    if (empty($name) || empty($review_message)) {
        $error = "Please fill in Name and Review Message.";
    } else {
        if ($id) {
            $stmt = $pdo->prepare("UPDATE blog_reviews SET name = ?, rating = ?, review_title = ?, review_message = ? WHERE id = ?");
            $stmt->execute([$name, $rating, $review_title, $review_message, $id]);
            header("Location: reviews.php?msg=Review+updated+successfully");
            exit;
        } else {
            // For adding manually, we default to no blog_id or a general one if needed
            // However, this form is primarily for editing existing blog reviews now
            $stmt = $pdo->prepare("INSERT INTO blog_reviews (name, rating, review_title, review_message, status) VALUES (?, ?, ?, ?, 'approved')");
            $stmt->execute([$name, $rating, $review_title, $review_message]);
            header("Location: reviews.php?msg=Review+added+successfully");
            exit;
        }
    }
}

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;"><?= $id ? 'Edit Patient Review' : 'Add Local Review' ?>
        </h2>
        <p class="text-muted">Refine patient feedback to ensure clarity and professional presentation.</p>
    </div>
    <a href="reviews.php" class="btn btn-light shadow-sm" style="border-radius: 10px; padding: 10px 20px;">
        <i class="fas fa-arrow-left me-2"></i> Back to List
    </a>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger shadow-sm border-0 mb-4"><i class="fas fa-exclamation-triangle me-2"></i>
        <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="table-card p-4 p-md-5">
            <form method="POST">
                <div class="row g-4">
                    <div class="col-md-8">
                        <label class="form-label fw-bold">Patient Name</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0"><i
                                    class="fas fa-user text-primary"></i></span>
                            <input type="text" name="name" class="form-control border-start-0 ps-0"
                                value="<?= htmlspecialchars($review['name']) ?>" placeholder="Patient Name" required>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Star Rating</label>
                        <select name="rating" class="form-select bg-light">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                                <option value="<?= $i ?>" <?= $review['rating'] == $i ? 'selected' : '' ?>><?= $i ?> Stars
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>

                <div class="mt-4">
                    <label class="form-label fw-bold">Review Headline</label>
                    <input type="text" name="review_title" class="form-control"
                        value="<?= htmlspecialchars($review['review_title']) ?>"
                        placeholder="e.g. Excellent Service, Very Helpful">
                </div>

                <div class="mt-4">
                    <label class="form-label fw-bold">Review Content</label>
                    <textarea name="review_message" class="form-control" rows="6"
                        placeholder="Patient's feedback content..."
                        required><?= htmlspecialchars($review['review_message']) ?></textarea>
                </div>

                <div class="d-flex justify-content-end mt-5">
                    <button type="submit" class="btn btn-primary px-5 py-3"
                        style="font-weight: 700; border-radius: 12px;">
                        <i class="fas fa-save me-2"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>