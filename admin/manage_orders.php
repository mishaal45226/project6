<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

try {
    $stmt = $pdo->query("
        SELECT o.order_id, o.user_id, o.address_id, o.order_date, o.total_amount, o.status, 
               o.name AS customer_name, o.email AS customer_email, o.phone AS customer_phone, 
               u.username, 
               a.address_line1, a.address_line2, a.city, a.state, a.postal_code, a.country
        FROM orders o
        JOIN users u ON o.user_id = u.user_id
        JOIN addresses a ON o.address_id = a.address_id
        ORDER BY o.order_date DESC
    ");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Order fetch error: ' . $e->getMessage());
    $orders = [];
    $error_message = 'Unable to fetch orders due to a database error. Please try again later.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Classic Vogue Admin</title>
    <link rel="stylesheet" href="../css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h2 style="margin-top: 100px;">Manage Orders</h2>
        <?php if (isset($error_message)): ?>
            <div class="errors">
                <p><?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>
        <?php if (empty($orders)): ?>
            <p>No orders found.</p>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order" style="border: 1px solid #ddd; padding: 30px; margin-bottom: 20px; border-radius: 5px;">
                    <h3>Order #<?php echo $order['order_id']; ?> - <?php echo htmlspecialchars($order['status']); ?>
                        <a href="edit_order.php?order_id=<?php echo $order['order_id']; ?>" class="button" style="margin-left: 60px;">Edit</a>
                    </h3>
                    <p><strong>User:</strong> <?php echo htmlspecialchars($order['username']); ?></p>
                    <p><strong>Customer:</strong> <?php echo htmlspecialchars($order['customer_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($order['customer_email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($order['customer_phone']); ?></p>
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
                    <p><strong>Total:</strong> $<?php echo number_format($order['total_amount'], 2); ?></p>
                    <p><strong>Placed:</strong> <?php echo $order['order_date']; ?></p>
                    <?php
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
                    <h4>Items:</h4>
                    <?php if (empty($items)): ?>
                        <p>No items found for this order.</p>
                    <?php else: ?>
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
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>