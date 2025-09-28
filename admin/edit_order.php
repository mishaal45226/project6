<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['order_id'])) {
    header("Location: manage_orders.php");
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT o.*, u.username, a.address_line1, a.address_line2, a.city, a.state, a.postal_code, a.country 
                           FROM orders o
                           JOIN users u ON o.user_id = u.user_id
                           JOIN addresses a ON o.address_id = a.address_id
                           WHERE o.order_id = ?");
    $stmt->execute([$_GET['order_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        header("Location: manage_orders.php");
        exit();
    }
} catch (PDOException $e) {
    error_log('Order fetch error for order_id ' . $_GET['order_id'] . ': ' . $e->getMessage());
    header("Location: manage_orders.php");
    exit();
}

$errors = [];
$success_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $status = $_POST['status'] ?? '';
    if (!in_array($status, ['pending', 'completed', 'cancelled'])) {
        $errors[] = "Invalid status selected.";
    }
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
            $stmt->execute([$status, $_GET['order_id']]);
            $success_message = "Order #{$order['order_id']} status updated successfully.";
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

try {
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name, p.stock 
        FROM order_items oi 
        JOIN products p ON oi.product_id = p.product_id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order['order_id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Order items fetch error for order_id ' . $order['order_id'] . ': ' . $e->getMessage());
    $items = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order #<?php echo $order['order_id']; ?> - Classic Vogue Admin</title>
    <link rel="stylesheet" href="../css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h2>Edit Order #<?php echo $order['order_id']; ?></h2>
        <?php if ($success_message): ?>
            <div class="success">
                <p><?php echo htmlspecialchars($success_message); ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="errors">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <div class="order-details" style="border: 1px solid #ddd; padding: 15px; margin-bottom: 20px; border-radius: 5px;">
            <p><strong>User:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
            <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($order['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['phone']); ?></p>
            <p><strong>Address:</strong> 
                <?php 
                echo htmlspecialchars($order['address_line1'] ?? '') . 
                     ($order['address_line2'] ? ', ' . htmlspecialchars($order['address_line2']) : '') . 
                     ', ' . htmlspecialchars($order['city'] ?? '') . 
                     ', ' . htmlspecialchars($order['state'] ?? '') . 
                     ' ' . htmlspecialchars($order['postal_code'] ?? '') . 
                     ', ' . htmlspecialchars($order['country'] ?? '');
                ?>
            </p>
            <p><strong>Total Amount:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
            <p><strong>Placed:</strong> <?php echo $order['order_date']; ?></p>
            <p><strong>Current Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>
            <?php if (!empty($items)): ?>
                <h4>Order Items:</h4>
                <table class="review-table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Subtotal</th>
                            <th>Current Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['name']); ?></td>
                                <td><?php echo $item['quantity']; ?></td>
                                <td>$<?php echo number_format($item['price'], 2); ?></td>
                                <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                <td>
                                    <?php echo $item['stock']; ?>
                                    <?php if ($item['stock'] <= 0): ?>
                                        <span style="color: red;"> (Out of Stock)</span>
                                    <?php elseif ($item['stock'] <= 5): ?>
                                        <span style="color: orange;"> (Low Stock)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No items found for this order.</p>
            <?php endif; ?>
        </div>
        <form method="POST" style="margin-bottom: 20px;">
            <label for="status">Status</label>
            <select name="status" id="status" required>
                <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
            </select>
            <button type="submit" class="button">Update Order</button>
        </form>
        <a href="manage_orders.php" class="button">Back to Orders</a>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>