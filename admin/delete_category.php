<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = [];

if (isset($_GET['category_id']) && is_numeric($_GET['category_id'])) {
    try {
        $category_id = $_GET['category_id'];

        // Check for dependent products
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $product_count = $stmt->fetchColumn();

        if ($product_count > 0) {
            $errors[] = "Cannot delete category: $product_count product(s) are associated with it. Reassign or delete them first.";
        } else {
            // Delete the category
            $stmt = $pdo->prepare("DELETE FROM categories WHERE category_id = ?");
            $stmt->execute([$category_id]);
            if ($stmt->rowCount() === 0) {
                $errors[] = "Category not found.";
            } else {
                $success[] = "Category deleted successfully.";
            }
        }
    } catch (PDOException $e) {
        error_log("Delete category error at " . date('Y-m-d H:i:s') . ": " . $e->getMessage());
        $errors[] = "Failed to delete category: " . htmlspecialchars($e->getMessage());
    }
} else {
    $errors[] = "Invalid category ID.";
}

// Store messages in session to display after redirect
$_SESSION['errors'] = $errors;
$_SESSION['success'] = $success;
header("Location: manage_categories.php");
exit();
?>