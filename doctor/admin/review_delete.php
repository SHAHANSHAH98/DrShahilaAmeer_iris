<?php
require 'config.php';
check_login();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id) {
    // Sync with blog_reviews table used in primary moderation list
    $stmt = $pdo->prepare("DELETE FROM blog_reviews WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: reviews.php?msg=Review+permanently+deleted");
    exit;
} else {
    header("Location: reviews.php");
    exit;
}
?>