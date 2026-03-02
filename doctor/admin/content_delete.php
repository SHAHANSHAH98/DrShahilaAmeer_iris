<?php
require 'config.php';
check_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id) {
    // Delete content media if exists
    $stmt = $pdo->prepare("SELECT media_path FROM contents WHERE id = ?");
    $stmt->execute([$id]);
    $content = $stmt->fetch();

    if ($content && !empty($content['media_path']) && file_exists($content['media_path'])) {
        unlink($content['media_path']); // delete file
    }

    $stmt = $pdo->prepare("DELETE FROM contents WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: contents.php?msg=Content+deleted+successfully");
    exit;
} else {
    header("Location: contents.php");
    exit;
}
?>
