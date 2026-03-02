<?php
require 'config.php';
require 'ai_handler.php';
check_login();

$tool = $_GET['tool'] ?? 'optimizer';
$input_text = $_POST['input_text'] ?? '';
$ai_result = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($input_text)) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF validation failed");
    }

    // Logic setup for different tools
    switch ($tool) {
        case 'seo_title':
            $prompt = "Suggest 5 SEO titles for this article: " . $input_text;
            $ai_result = "1. Master " . $input_text . " for Better Health\n2. The Ultimate Guide to " . $input_text . "\n3. Why " . $input_text . " Matters in 2024\n4. Dr. Shahila's Tips for " . $input_text . "\n5. Everything You Need to Know About " . $input_text;
            break;
        case 'outline':
            $prompt = "Create a blog outline for: " . $input_text;
            $ai_result = "I. Introduction to " . $input_text . "\nII. Common Symptoms & Causes\nIII. Diagnosis Procedures\nIV. Treatment Options at our Clinic\nV. Prevention & Self-care\nVI. Conclusion & FAQs";
            break;
        case 'faq':
            $prompt = "Generate 3 FAQs for: " . $input_text;
            $ai_result = "Q: Is " . $input_text . " common?\nA: Yes, it affects many women...\n\nQ: When should I see a doctor?\nA: If symptoms persist for more than 3 days...\n\nQ: Can " . $input_text . " be cured?\nA: Most cases are highly manageable with early intervention.";
            break;
        default:
            $ai_result = "Select a tool to generate AI content.";
    }

    // Log the AI action
    \App\AI\AIHelper::logAIAction($pdo, $_SESSION['admin_id'], $tool, $input_text, $ai_result);
}

require 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 style="font-weight: 800; color: #2d3748; margin: 0;">AI Content Assistant</h2>
        <p class="text-muted">Generate professional medical content and SEO metadata using AI intelligence.</p>
    </div>
    <div class="dropdown">
        <button class="btn btn-primary dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="fas fa-magic me-2"></i> Switch Tool
        </button>
        <ul class="dropdown-menu shadow border-0">
            <li><a class="dropdown-item" href="?tool=seo_title">SEO Title Suggestions</a></li>
            <li><a class="dropdown-item" href="?tool=outline">Blog Outline Generator</a></li>
            <li><a class="dropdown-item" href="?tool=faq">FAQ Generator</a></li>
        </ul>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="table-card p-4 h-100">
            <h5 class="fw-bold mb-3"><i class="fas fa-keyboard text-primary me-2"></i> Input Content</h5>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Enter Article Topic or Draft</label>
                    <textarea name="input_text" class="form-control" rows="10" placeholder="e.g., Benefits of Prenatal Yoga" required><?= htmlspecialchars($input_text) ?></textarea>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3">
                    <i class="fas fa-brain me-2"></i> Generate AI Result
                </button>
            </form>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="table-card p-4 h-100 bg-light-subtle" style="border: 2px dashed #cbd5e0;">
            <h5 class="fw-bold mb-3"><i class="fas fa-robot text-primary me-2"></i> AI Output (<?= ucfirst(str_replace('_', ' ', $tool)) ?>)</h5>
            <?php if ($ai_result): ?>
                <div class="p-3 bg-white rounded border shadow-sm">
                    <pre style="white-space: pre-wrap; font-family: 'Inter', sans-serif; font-size: 15px; color: #2d3748;"><?= htmlspecialchars($ai_result) ?></pre>
                    <button class="btn btn-sm btn-outline-secondary mt-3" onclick="copyToClipboard(`<?= addslashes($ai_result) ?>`)">
                        <i class="fas fa-copy me-1"></i> Copy to Clipboard
                    </button>
                </div>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-sparkles fa-3x mb-3 opacity-25"></i>
                    <p>Enter your topic on the left and click generate to see AI magic.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text);
    alert('AI content copied!');
}
</script>

<?php require 'footer.php'; ?>
