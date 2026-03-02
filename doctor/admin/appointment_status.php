<?php
require 'config.php';
check_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$status = isset($_GET['status']) ? $_GET['status'] : '';

$allowed_statuses = ['pending', 'completed', 'cancelled'];

if ($id && in_array($status, $allowed_statuses)) {
    $stmt = $pdo->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    header("Location: appointments.php?msg=Status+updated+successfully");
} else {
    header("Location: appointments.php");
}
exit;
?>
