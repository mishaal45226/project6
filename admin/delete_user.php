<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    header("Location: manage_users.php?error=Invalid user ID.");
    exit();
}

$user_id = (int)$_GET['user_id'];

try {
    $pdo->beginTransaction();

    // Check if the user exists and get their role
    $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        error_log("User with user_id $user_id not found.");
        header("Location: manage_users.php?error=User not found.");
        exit();
    }

    // Prevent deletion of admin users (allow only 'user' role to be deleted)
    if ($user['role'] !== 'user') {
        error_log("Attempted to delete non-user (role: {$user['role']}) with user_id $user_id.");
        header("Location: manage_users.php?error=Cannot delete an admin user.");
        exit();
    }

    // Delete related records in the correct order with explicit checks
    // Step 1: Delete order_items (depends on orders)
    $stmt = $pdo->prepare("DELETE oi FROM order_items oi JOIN orders o ON oi.order_id = o.order_id WHERE o.user_id = ?");
    $stmt->execute([$user_id]);
    $order_items_deleted = $stmt->rowCount();
    error_log("Deleted $order_items_deleted order_items for user_id $user_id.");
    if ($stmt->errorCode() !== '00000') {
        throw new PDOException("Failed to delete order_items: " . implode(" ", $stmt->errorInfo()));
    }

    // Step 2: Delete orders (depends on addresses and payments)
    $stmt = $pdo->prepare("DELETE FROM orders WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $orders_deleted = $stmt->rowCount();
    error_log("Deleted $orders_deleted orders for user_id $user_id.");
    if ($stmt->errorCode() !== '00000') {
        throw new PDOException("Failed to delete orders: " . implode(" ", $stmt->errorInfo()));
    }

    // Step 3: Delete other related records
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    error_log("Deleted cart items for user_id $user_id.");

    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ?");
    $stmt->execute([$user_id]);
    error_log("Deleted wishlist items for user_id $user_id.");

    $stmt = $pdo->prepare("DELETE FROM payments WHERE user_id = ?");
    $stmt->execute([$user_id]);
    error_log("Deleted payments for user_id $user_id.");

    $stmt = $pdo->prepare("DELETE FROM addresses WHERE user_id = ?");
    $stmt->execute([$user_id]);
    error_log("Deleted addresses for user_id $user_id.");

    // Step 4: Finally delete the user
    $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    if ($stmt->rowCount() > 0) {
        $pdo->commit();
        error_log("Successfully deleted user with user_id $user_id.");
        header("Location: manage_users.php?success=User and related records deleted successfully.");
        exit();
    } else {
        $pdo->rollBack();
        error_log("No rows affected when deleting user with user_id $user_id.");
        header("Location: manage_users.php?error=Failed to delete user: User not found or already deleted.");
        exit();
    }
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log("Error deleting user_id $user_id and related records: " . $e->getMessage());
    header("Location: manage_users.php?error=Failed to delete user and related records due to a database error: " . urlencode($e->getMessage()));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete User - Classic Vogue Admin</title>
    <link rel="stylesheet" href="../css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h2>Deleting User...</h2>
        <p>If you are not redirected, <a href="manage_users.php">click here</a>.</p>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>