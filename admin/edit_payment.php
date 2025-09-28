<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = [];
$payment = [];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $errors[] = "Invalid payment ID.";
} else {
    try {
        $id = $_GET['id'];
        $stmt = $pdo->prepare("SELECT p.*, u.username, u.name FROM payments p JOIN users u ON p.user_id = u.user_id WHERE payment_id = ?");
        $stmt->execute([$id]);
        $payment = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$payment) {
            $errors[] = "Payment not found.";
        }

        // Handle form submission
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $order_id = $_POST['order_id'];
            $payment_method = $_POST['payment_method'];
            $transaction_id = $_POST['transaction_id'] ?? null;
            $amount = $_POST['amount'];
            $status = $_POST['status'];

            if (empty($order_id) || empty($payment_method) || empty($amount) || empty($status)) {
                $errors[] = "All required fields must be filled.";
            } elseif (!is_numeric($amount) || $amount <= 0) {
                $errors[] = "Amount must be a positive number.";
            } else {
                $stmt = $pdo->prepare("UPDATE payments SET order_id = ?, payment_method = ?, transaction_id = ?, amount = ?, status = ? WHERE payment_id = ?");
                $stmt->execute([$order_id, $payment_method, $transaction_id, $amount, $status, $id]);
                $success[] = "Payment updated successfully.";
                header("Location: manage_payments.php");
                exit();
            }
        }
    } catch (PDOException $e) {
        error_log("Edit payment error: " . $e->getMessage());
        $errors[] = "An error occurred: " . htmlspecialchars($e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Payment - Classic Vogue Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .container {
            padding: 20px;
            max-width: 600px;
            margin: 0 auto;
        }
        .errors, .success {
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .errors {
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
        }
        .success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #a5d6a7;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
        }
        .form-group input, .form-group select {
            padding: 5px;
            width: 100%;
            max-width: 300px;
        }
        button {
            padding: 5px 10px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #0056b3;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h1>Edit Payment</h1>

        <?php if (!empty($errors)): ?>
            <div class="errors">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success">
                <?php foreach ($success as $message): ?>
                    <p><?php echo $message; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($errors) && $payment): ?>
            <form method="POST">
                <div class="form-group">
                    <label>Order ID: <input type="number" name="order_id" value="<?php echo htmlspecialchars($payment['order_id']); ?>" required></label>
                </div>
                <div class="form-group">
                    <label>Payment Method:
                        <select name="payment_method" required>
                            <option value="bank_account" <?php echo $payment['payment_method'] == 'bank_account' ? 'selected' : ''; ?>>Bank Account</option>
                            <option value="easypaisa" <?php echo $payment['payment_method'] == 'easypaisa' ? 'selected' : ''; ?>>EasyPaisa</option>
                            <option value="jazzcash" <?php echo $payment['payment_method'] == 'jazzcash' ? 'selected' : ''; ?>>JazzCash</option>
                            <option value="cod" <?php echo $payment['payment_method'] == 'cod' ? 'selected' : ''; ?>>COD</option>
                        </select>
                    </label>
                </div>
                <div class="form-group">
                    <label>Transaction ID: <input type="text" name="transaction_id" value="<?php echo htmlspecialchars($payment['transaction_id'] ?? ''); ?>"></label>
                </div>
                <div class="form-group">
                    <label>Amount: <input type="number" step="0.01" name="amount" value="<?php echo htmlspecialchars($payment['amount']); ?>" required></label>
                </div>
                <div class="form-group">
                    <label>Status:
                        <select name="status" required>
                            <option value="pending" <?php echo $payment['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $payment['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="failed" <?php echo $payment['status'] == 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </label>
                </div>
                <button type="submit">Update Payment</button>
            </form>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>