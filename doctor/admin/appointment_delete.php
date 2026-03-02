<?php
require 'config.php';
check_login();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id) {
    $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: appointments.php?msg=Appointment+deleted+successfully");
} else {
    header("Location: appointments.php");
}
exit;
?>
