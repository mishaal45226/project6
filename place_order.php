<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['order_details'])) {
    header('Location: login.php');
    exit();
}

error_log('Session order_details: ' . print_r($_SESSION['order_details'], true));

// Use session address_id as primary source, fallback to GET if needed
$address_id = $_SESSION['order_details']['address_id'] ?? (isset($_GET['address_id']) && is_numeric($_GET['address_id']) ? (int)$_GET['address_id'] : 0);
error_log('Using address_id: ' . $address_id);

if ($address_id <= 0) {
    error_log('Invalid or missing address_id: ' . $address_id . ' for user_id: ' . $_SESSION['user_id']);
    header('Location: order_details.php?error=no_address');
    exit();
}

try {
    $pdo->beginTransaction();

    // Validate user_id
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        error_log('Invalid user_id: ' . $_SESSION['user_id']);
        throw new Exception('Invalid user. Please log in again.');
    }

    // Validate address_id
    $stmt = $pdo->prepare("SELECT address_id FROM addresses WHERE address_id = ? AND user_id = ?");
    $stmt->execute([$address_id, $_SESSION['user_id']]);
    if (!$stmt->fetch()) {
        error_log('Invalid address ID: ' . $address_id . ' for user_id: ' . $_SESSION['user_id']);
        throw new Exception('Invalid address. Please select a valid shipping address.');
    }

    // Fetch cart items
    $stmt = $pdo->prepare("SELECT product_id, quantity FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    error_log('Cart items count: ' . count($cartItems) . ', Items: ' . print_r($cartItems, true));

    if (empty($cartItems)) {
        throw new Exception('Cart is empty. Please add items before placing an order.');
    }

    // Fetch product prices and current stock
    $productPrices = [];
    $productStocks = [];
    $productIds = array_column($cartItems, 'product_id');
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    $stmt = $pdo->prepare("SELECT product_id, price, stock FROM products WHERE product_id IN ($placeholders)");
    $stmt->execute($productIds);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $productPrices[$row['product_id']] = $row['price'] ?: 29.99;
        $productStocks[$row['product_id']] = $row['stock'];
    }
    error_log('Product prices and stocks fetched: ' . print_r(['prices' => $productPrices, 'stocks' => $productStocks], true));

    // Calculate total amount and check/update stock
    $totalAmount = 0;
    foreach ($cartItems as $item) {
        if (!isset($productPrices[$item['product_id']])) {
            error_log('Product not found: ' . $item['product_id']);
            throw new Exception('Product not found: ID ' . $item['product_id']);
        }
        $price = $productPrices[$item['product_id']];
        if ($price <= 0) {
            error_log('Invalid price for product_id: ' . $item['product_id']);
            throw new Exception('Invalid product price for product ID: ' . $item['product_id']);
        }
        $totalAmount += $price * $item['quantity'];

        // Check and update stock for every purchase
        $currentStock = $productStocks[$item['product_id']] ?? 0;
        if ($currentStock < $item['quantity']) {
            error_log('Insufficient stock for product_id: ' . $item['product_id'] . ' (Requested: ' . $item['quantity'] . ', Available: ' . $currentStock . ')');
            throw new Exception('Insufficient stock for product ID: ' . $item['product_id']);
        }
        $newStock = $currentStock - $item['quantity'];
        $stmt = $pdo->prepare("UPDATE products SET stock = ? WHERE product_id = ?");
        $stmt->execute([$newStock, $item['product_id']]);
        error_log('Stock updated for product_id: ' . $item['product_id'] . ' from ' . $currentStock . ' to ' . $newStock);
    }
    error_log('Calculated total amount: ' . $totalAmount);

    // Insert into orders
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, address_id, order_date, total_amount, status, name, email, phone) 
        VALUES (:user_id, :address_id, NOW(), :total_amount, 'pending', :name, :email, :phone)
    ");
    $stmt->execute([
        ':user_id' => $_SESSION['user_id'],
        ':address_id' => $address_id,
        ':total_amount' => $totalAmount,
        ':name' => $_SESSION['order_details']['name'] ?? 'Unknown',
        ':email' => $_SESSION['order_details']['email'] ?? 'unknown@example.com',
        ':phone' => $_SESSION['order_details']['phone'] ?? '000-000-0000'
    ]);
    $orderId = $pdo->lastInsertId();

    // Insert order items
    foreach ($cartItems as $item) {
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, quantity, price) 
            VALUES (:order_id, :product_id, :quantity, :price)
        ");
        $stmt->execute([
            ':order_id' => $orderId,
            ':product_id' => $item['product_id'],
            ':quantity' => $item['quantity'],
            ':price' => $productPrices[$item['product_id']]
        ]);
    }

    // Insert payment details
    $payment_method = $_SESSION['order_details']['payment_method'] ?? null;
    error_log('Payment method: ' . $payment_method);
    if (!$payment_method || !in_array($payment_method, ['bank_account', 'easypaisa', 'jazzcash', 'cod'])) {
        throw new Exception('Invalid or no payment method selected. Please choose a payment method.');
    }
    $transaction_id = ($payment_method === 'cod') ? NULL : uniqid();
    $stmt = $pdo->prepare("
        INSERT INTO payments (order_id, user_id, payment_method, transaction_id, amount) 
        VALUES (:order_id, :user_id, :payment_method, :transaction_id, :amount)
    ");
    $stmt->execute([
        ':order_id' => $orderId,
        ':user_id' => $_SESSION['user_id'],
        ':payment_method' => $payment_method,
        ':transaction_id' => $transaction_id,
        ':amount' => $totalAmount
    ]);
    $payment_id = $pdo->lastInsertId();

    // Update orders with payment_id
    $stmt = $pdo->prepare("UPDATE orders SET payment_id = :payment_id WHERE order_id = :order_id");
    $stmt->execute([':payment_id' => $payment_id, ':order_id' => $orderId]);

    // Clear cart
    $stmt = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);

    // Clear session order_details
    unset($_SESSION['order_details']);
    $pdo->commit();
    error_log('Order placed successfully with order_id: ' . $orderId);

    header('Location: payment_details.php?order_id=' . $orderId);
    exit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('Order placement error: ' . $e->getMessage());
    header('Location: checkout.php?error=order_failed&message=' . urlencode($e->getMessage()));
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Place Order - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h2>Processing Order...</h2>
        <p>If you are not redirected, <a href="orders.php">click here</a>.</p>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>