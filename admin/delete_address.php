<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_addresses.php?error=" . urlencode("Invalid address ID."));
    exit();
}

try {
    $address_id = (int)$_GET['id'];
    $pdo->beginTransaction();

    // Delete related order_items
    $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id IN (SELECT order_id FROM orders WHERE address_id = ?)");
    $stmt->execute([$address_id]);

    // Delete related orders
    $stmt = $pdo->prepare("DELETE FROM orders WHERE address_id = ?");
    $stmt->execute([$address_id]);

    // Delete the address
    $stmt = $pdo->prepare("DELETE FROM addresses WHERE address_id = ?");
    $stmt->execute([$address_id]);

    if ($stmt->rowCount() === 0) {
        throw new PDOException("No address found with ID $address_id.");
    }

    $pdo->commit();
    header("Location: manage_addresses.php?success=" . urlencode("Address deleted successfully."));
    exit();
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Delete error for address_id $address_id: " . $e->getMessage());
    header("Location: manage_addresses.php?error=" . urlencode("Failed to delete address: " . $e->getMessage()));
    exit();
}
?>