<?php
require_once 'admin/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$blog_id = isset($_POST['blog_id']) ? (int) $_POST['blog_id'] : 0;
$parent_id = !empty($_POST['parent_id']) ? (int) $_POST['parent_id'] : null;
$rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$title = trim($_POST['review_title'] ?? '');
$message = trim($_POST['review_message'] ?? '');

// Validation
if (!$blog_id || empty($name) || empty($email) || empty($message)) {
    echo json_encode(['success' => false, 'message' => 'Please fill all required fields.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Invalid email address.']);
    exit;
}

if (!$parent_id && ($rating < 1 || $rating > 5)) {
    echo json_encode(['success' => false, 'message' => 'Please provide a rating between 1 and 5.']);
    exit;
}

try {
    // Prevent duplicate review for same blog by same email (non-reply)
    if (!$parent_id) {
        $check = $pdo->prepare("SELECT id FROM blog_reviews WHERE blog_id = ? AND email = ? AND parent_id IS NULL");
        $check->execute([$blog_id, $email]);
        if ($check->fetch()) {
            echo json_encode(['success' => false, 'message' => 'You have already reviewed this article.']);
            exit;
        }
    }

    $stmt = $pdo->prepare("INSERT INTO blog_reviews (blog_id, parent_id, name, email, rating, review_title, review_message, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
    $stmt->execute([$blog_id, $parent_id, $name, $email, ($parent_id ? null : $rating), $title, $message]);

    echo json_encode(['success' => true, 'message' => 'Your review has been submitted and is awaiting approval.']);
} catch (PDOException $e) {
    error_log("Review Submission Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A system error occurred. Please try again later.']);
}
