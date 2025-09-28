<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = [];

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    try {
        $id = $_GET['id'];
        $stmt = $pdo->prepare("DELETE FROM payments WHERE payment_id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
        $success[] = "Payment deleted successfully.";
    } catch (PDOException $e) {
        error_log("Delete payment error: " . $e->getMessage());
        $errors[] = "An error occurred: " . htmlspecialchars($e->getMessage());
    }
} else {
    $errors[] = "Invalid payment ID.";
}

header("Location: manage_payments.php");
exit();
?>