<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = (int)$_GET['order_id'];

try {
    $stmt = $pdo->prepare("SELECT o.total_amount, p.payment_method, p.transaction_id, p.status AS payment_status 
                          FROM orders o 
                          JOIN payments p ON o.payment_id = p.payment_id 
                          WHERE o.order_id = ? AND o.user_id = ?");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        header("Location: orders.php");
        exit();
    }
} catch (PDOException $e) {
    error_log('Order fetch error: ' . $e->getMessage());
    header("Location: orders.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmation - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h1>Order Confirmation</h1>
        <p>Thank you for your order! Order ID: <?php echo $order_id; ?></p>
        <p>Total Amount: $<?php echo number_format($order['total_amount'], 2); ?></p>
        <p>Payment Method: <?php echo htmlspecialchars($order['payment_method']); ?></p>
        <p>Payment Status: <?php echo htmlspecialchars($order['payment_status']); ?></p>
        <?php if ($order['payment_method'] === 'bank_account'): ?>
            <p>Your bank account details have been submitted. We will process your payment shortly.</p>
        <?php elseif ($order['payment_method'] === 'easypaisa'): ?>
            <p>Your EasyPaisa account details have been submitted. We will process your payment shortly.</p>
        <?php elseif ($order['payment_method'] === 'jazzcash'): ?>
            <p>Your JazzCash account details have been submitted. We will process your payment shortly.</p>
        <?php elseif ($order['payment_method'] === 'cod'): ?>
            <p>Payment will be collected upon delivery.</p>
        <?php endif; ?>
        <a href="orders.php" class="button">View Orders</a>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>