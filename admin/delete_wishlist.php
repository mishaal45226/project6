<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_wishlists.php?error=" . urlencode("Invalid or missing wishlist ID."));
    exit();
}

try {
    $wishlist_id = (int)$_GET['id'];
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE wishlist_id = ?");
    $stmt->execute([$wishlist_id]);
    if ($stmt->rowCount() === 0) {
        throw new PDOException("No wishlist entry found with ID $wishlist_id.");
    }
    $success = "Wishlist entry deleted successfully.";
    header("Location: manage_wishlists.php?success=" . urlencode($success));
    exit();
} catch (PDOException $e) {
    error_log("Wishlist deletion error: " . $e->getMessage() . " | ID attempted: " . ($_GET['id'] ?? 'not set'));
    header("Location: manage_wishlists.php?error=" . urlencode("Failed to delete wishlist entry: " . $e->getMessage()));
    exit();
}
?>