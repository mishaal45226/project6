<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['order_details'])) {
    header('Location: login.php');
    exit();
}

// Check for error query parameter
$error_message = '';
$is_order_failed = false;
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'no_address') {
        $error_message = 'Please provide your shipping address to proceed with checkout.';
    } elseif ($_GET['error'] === 'empty') {
        $error_message = 'Your cart is empty. Please add items to proceed.';
    } elseif ($_GET['error'] === 'order_failed') {
        $is_order_failed = true;
        $error_message = isset($_GET['message']) ? urldecode($_GET['message']) : 'Order placement failed due to an unexpected issue.';
    }
}

// Validate address_id and fetch address details
$address = [];
if (!isset($_SESSION['order_details']['address_id']) || empty($_SESSION['order_details']['address_id'])) {
    error_log('No address_id in session for user_id: ' . $_SESSION['user_id']);
    header('Location: order_details.php?error=no_address');
    exit();
}

try {
    $stmt = $pdo->prepare("SELECT address_line1, address_line2, city, state, postal_code, country FROM addresses WHERE address_id = ?");
    $stmt->execute([$_SESSION['order_details']['address_id']]);
    $address = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$address) {
        error_log('Address not found for address_id: ' . $_SESSION['order_details']['address_id']);
        header('Location: order_details.php?error=no_address');
        exit();
    }
} catch (Exception $e) {
    error_log('Address fetch error: ' . $e->getMessage());
    header('Location: order_details.php?error=no_address');
    exit();
}

try {
    $stmt = $pdo->prepare("
        SELECT c.cart_id, c.product_id, c.quantity, p.name, p.price, p.image, p.stock 
        FROM cart c 
        JOIN products p ON c.product_id = p.product_id 
        WHERE c.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total = 0;
    $stock_error = '';
    foreach ($cart_items as $item) {
        $total += $item['price'] * $item['quantity'];
        if ($item['stock'] < $item['quantity']) {
            $stock_error = 'Insufficient stock for product: ' . htmlspecialchars($item['name']) . ' (Requested: ' . $item['quantity'] . ', Available: ' . $item['stock'] . ').';
            break;
        }
    }

    if (empty($cart_items)) {
        error_log('Cart is empty for user_id: ' . $_SESSION['user_id']);
        header('Location: cart.php?error=empty');
        exit();
    }

    if ($stock_error) {
        $error_message = $stock_error;
    }
} catch (Exception $e) {
    error_log('Checkout display error: ' . $e->getMessage());
    $cart_items = [];
    $total = 0;
}

// Store total amount in session for place_order.php
$_SESSION['order_details']['total_amount'] = $total;

// Handle payment method selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['payment_method'])) {
    if ($stock_error) {
        // Prevent form submission if there's a stock issue
        $error_message = $stock_error;
    } else {
        $payment_method = $_POST['payment_method'];
        $_SESSION['order_details']['payment_method'] = $payment_method;
        header('Location: place_order.php');
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h2>Checkout</h2>
        <?php if ($error_message): ?>
            <div class="errors">
                <p><?php echo htmlspecialchars($error_message); ?></p>
                <?php if ($is_order_failed || $stock_error): ?>
                    <p>Please <a href="cart.php">return to your cart</a> to adjust your order or select a different product.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($cart_items) && !$stock_error): ?>
            <h3>Order Summary</h3>
            <table class="review-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart_items as $item): ?>
                        <tr>
                            <td><img src="images/<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 50px; height: 50px; object-fit: cover;"></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td>$<?php echo number_format($item['price'], 2); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td>$<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <h3>Total: $<?php echo number_format($total, 2); ?></h3>
            <h3>Shipping Details</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['order_details']['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['order_details']['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($_SESSION['order_details']['phone']); ?></p>
            <p><strong>Address:</strong> 
                <?php 
                echo htmlspecialchars($address['address_line1'] ?? '') . 
                     ($address['address_line2'] ? ', ' . htmlspecialchars($address['address_line2']) : '') . 
                     ', ' . htmlspecialchars($address['city'] ?? '') . 
                     ', ' . htmlspecialchars($address['state'] ?? '') . 
                     ' ' . htmlspecialchars($address['postal_code'] ?? '') . 
                     ', ' . htmlspecialchars($address['country'] ?? '');
                ?>
            </p>
            <h3>Select Payment Method</h3>
            <form method="POST">
                <div>
                    <label>Payment Method</label>
                    <select name="payment_method" required>
                        <option value="">Select payment method</option>
                        <option value="bank_account">Bank Account Transfer</option>
                        <option value="easypaisa">EasyPaisa</option>
                        <option value="jazzcash">JazzCash</option>
                        <option value="cod">Cash on Delivery</option>
                    </select>
                </div>
                <div>
                    <button type="submit" class="button">Proceed to Place Order</button>
                </div>
            </form>
            <a href="cart.php" class="button">Back to Cart</a>
        <?php else: ?>
            <p>Your cart is empty.</p>
            <a href="products.php" class="button">Continue Shopping</a>
        <?php endif; ?>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>