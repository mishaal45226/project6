<?php
include '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: manage_password_resets.php");
    exit();
}

try {
    $stmt = $pdo->prepare("DELETE FROM password_resets WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    header("Location: manage_password_resets.php");
    exit();
} catch (PDOException $e) {
    echo "Error deleting password reset: " . $e->getMessage();
}
?>