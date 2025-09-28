<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = (int)$_GET['order_id'];

try {
    $stmt = $pdo->prepare("
        SELECT p.payment_method, p.amount 
        FROM payments p 
        JOIN orders o ON p.order_id = o.order_id 
        WHERE p.order_id = ? AND p.user_id = ?
    ");
    $stmt->execute([$order_id, $user_id]);
    $payment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        error_log('Payment not found for order_id: ' . $order_id . ' and user_id: ' . $user_id);
        header('Location: orders.php?error=payment_not_found');
        exit();
    }
} catch (PDOException $e) {
    error_log('Payment fetch error: ' . $e->getMessage());
    header('Location: orders.php?error=payment_fetch_failed');
    exit();
}

$payment_method = $payment['payment_method'];
$amount = $payment['amount'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log('Form submitted with data: ' . print_r($_POST, true));
    try {
        $pdo->beginTransaction();

        if ($payment_method === 'bank_account') {
            $account_number = trim($_POST['account_number'] ?? '');
            if (empty($account_number)) {
                throw new Exception('Bank account number is required.');
            }
            $stmt = $pdo->prepare("UPDATE payments SET transaction_id = ?, status = 'pending' WHERE order_id = ? AND user_id = ?");
            $stmt->execute([uniqid(), $order_id, $user_id]);
        } elseif ($payment_method === 'easypaisa') {
            $account_number = trim($_POST['account_number'] ?? '');
            if (empty($account_number)) {
                throw new Exception('EasyPaisa account number is required.');
            }
            $stmt = $pdo->prepare("UPDATE payments SET transaction_id = ?, status = 'pending' WHERE order_id = ? AND user_id = ?");
            $stmt->execute([uniqid(), $order_id, $user_id]);
        } elseif ($payment_method === 'jazzcash') {
            $account_number = trim($_POST['account_number'] ?? '');
            if (empty($account_number)) {
                throw new Exception('JazzCash account number is required.');
            }
            $stmt = $pdo->prepare("UPDATE payments SET transaction_id = ?, status = 'pending' WHERE order_id = ? AND user_id = ?");
            $stmt->execute([uniqid(), $order_id, $user_id]);
        } elseif ($payment_method === 'cod') {
            $stmt = $pdo->prepare("UPDATE payments SET status = 'pending' WHERE order_id = ? AND user_id = ?");
            $stmt->execute([$order_id, $user_id]);
        } else {
            throw new Exception('Invalid payment method: ' . $payment_method);
        }

        $pdo->commit();
        error_log('Payment details updated successfully for order_id: ' . $order_id . ' with method: ' . $payment_method);
        header("Location: order_confirmation.php?order_id=" . $order_id);
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log('Payment details update error: ' . $e->getMessage());
        $error_message = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Details - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h2>Payment Details</h2>
        <p>Order ID: <?php echo htmlspecialchars($order_id); ?></p>
        <p>Amount: $<?php echo number_format($amount, 2); ?></p>
        <p>Payment Method: <?php echo htmlspecialchars($payment_method); ?></p>

        <?php if (isset($error_message)): ?>
            <div class="errors">
                <p><?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?php if ($payment_method === 'bank_account'): ?>
                <p>Please provide your bank account details for the transfer:</p>
                <div>
                    <label>Bank Account Number</label>
                    <input type="text" name="account_number" required placeholder="Enter your bank account number">
                </div>
                <p>Transfer $<?php echo number_format($amount, 2); ?> to the following account:</p>
                <p>Bank Name:Bank Al Habib Limited</p>
                <p>Account Number: 1234567890</p>
                <p>IBAN: PK12EXAM1234567890123456</p>
            <?php elseif ($payment_method === 'easypaisa'): ?>
                <p>Please provide your EasyPaisa account details:</p>
                <div>
                    <label>EasyPaisa Account Number</label>
                    <input type="text" name="account_number" required placeholder="Enter your EasyPaisa account number">
                </div>
                <p>Send $<?php echo number_format($amount, 2); ?> from your EasyPaisa account.</p>
            <?php elseif ($payment_method === 'jazzcash'): ?>
                <p>Please provide your JazzCash account details:</p>
                <div>
                    <label>JazzCash Account Number</label>
                    <input type="text" name="account_number" required placeholder="Enter your JazzCash account number">
                </div>
                <p>Send $<?php echo number_format($amount, 2); ?> from your JazzCash account.</p>
            <?php elseif ($payment_method === 'cod'): ?>
                <p>You have chosen Cash on Delivery. No additional details are required.</p>
                <p>Payment of $<?php echo number_format($amount, 2); ?> will be collected upon delivery.</p>
            <?php else: ?>
                <p>Invalid payment method selected.</p>
            <?php endif; ?>
            <div>
                <button type="submit" class="button">Confirm Payment Details</button>
            </div>
        </form>
        <a href="orders.php" class="button">Back to Orders</a>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>