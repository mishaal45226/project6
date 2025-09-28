<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = [];
$payments = [];

try {
    // Fetch payments with user details
    $stmt = $pdo->query("
        SELECT p.*, u.username, u.name
        FROM payments p 
        JOIN users u ON p.user_id = u.user_id
        ORDER BY p.payment_date DESC
    ");
    $payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Handle add payment
    if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_payment'])) {
        $user_id = $_POST['user_id'];
        $order_id = $_POST['order_id'];
        $payment_method = $_POST['payment_method'];
        $transaction_id = $_POST['transaction_id'] ?? null;
        $amount = $_POST['amount'];
        $status = $_POST['status'];

        if (empty($user_id) || empty($order_id) || empty($amount) || empty($payment_method) || empty($status)) {
            $errors[] = "All required fields must be filled.";
        } elseif (!is_numeric($amount) || $amount <= 0) {
            $errors[] = "Amount must be a positive number.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO payments (user_id, order_id, payment_method, transaction_id, amount, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $order_id, $payment_method, $transaction_id, $amount, $status]);
            $success[] = "Payment added successfully.";
            // Refresh payments after addition
            $payments = $pdo->query("SELECT p.*, u.username, u.name FROM payments p JOIN users u ON p.user_id = u.user_id ORDER BY p.payment_date DESC")->fetchAll(PDO::FETCH_ASSOC);
        }
    }

    // Handle delete payment
    if (isset($_GET['delete']) && isset($_GET['id'])) {
        $id = $_GET['id'];
        $stmt = $pdo->prepare("DELETE FROM payments WHERE payment_id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION['user_id']]);
        header("Location: manage_payments.php");
        exit();
    }

} catch (PDOException $e) {
    error_log("Payments management error: " . $e->getMessage());
    $errors[] = "An error occurred: " . htmlspecialchars($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Payments - Classic Vogue Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .container {
            padding: 20px;
            max-width: 1400px;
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

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
        }

        table th, table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            white-space: normal;
        }

        table th {
            background-color: #f2f2f2;
        }

        .button {
            display: inline-block;
            padding: 3px 6px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 0 2px;
            margin-bottom:60px;
        }

        .button:hover {
            background-color: #0056b3;
        }

        .delete-btn {
            background-color: #dc3545;
        }

        .delete-btn:hover {
            background-color: #c82333;
        }

        table th:nth-child(1), table td:nth-child(1) { min-width: 50px; } /* Payment ID */
        table th:nth-child(2), table td:nth-child(2) { min-width: 120px; } /* User */
        table th:nth-child(3), table td:nth-child(3) { min-width: 100px; } /* Name */
        table th:nth-child(4), table td:nth-child(4) { min-width: 50px; } /* Order ID */
        table th:nth-child(5), table td:nth-child(5) { min-width: 80px; } /* Amount */
        table th:nth-child(6), table td:nth-child(6) { min-width: 100px; } /* Payment Method */
        table th:nth-child(7), table td:nth-child(7) { min-width: 100px; } /* Transaction ID */
        table th:nth-child(8), table td:nth-child(8) { min-width: 80px; } /* Status */
        table th:nth-child(9), table td:nth-child(9) { min-width: 150px; } /* Payment Date */
        table th:nth-child(10), table td:nth-child(10) { min-width: 150px; text-align: center; white-space: nowrap; } /* Actions */

        .add-form {
            margin-bottom: 20px;
            padding: 15px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .add-form label {
            display: block;
            margin: 10px 0 5px;
        }

        .add-form input, .add-form select {
            padding: 5px;
            width: 200px;
            margin-bottom: 10px;
        }

        .add-form button {
            padding: 5px 10px;
            background-color: #28a745;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }

        .add-form button:hover {
            background-color: #218838;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h1>Manage Payments</h1>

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

        <!-- Add Payment Form -->
        <div class="add-form">
            <h3>Add New Payment</h3>
            <form method="POST">
                <label>User ID: <input type="number" name="user_id" required></label>
                <label>Order ID: <input type="number" name="order_id" required></label>
                <label>Payment Method:
                    <select name="payment_method" required>
                        <option value="bank_account">Bank Account</option>
                        <option value="easypaisa">EasyPaisa</option>
                        <option value="jazzcash">JazzCash</option>
                        <option value="cod">COD</option>
                    </select>
                </label>
                <label>Transaction ID: <input type="text" name="transaction_id"></label>
                <label>Amount: <input type="number" step="0.01" name="amount" required></label>
                <label>Status:
                    <select name="status" required>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                        <option value="failed">Failed</option>
                    </select>
                </label>
                <button type="submit" name="add_payment">Add Payment</button>
            </form>
        </div>

        <?php if (empty($payments)): ?>
            <p>No payments found.</p>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>User</th>
                            <th>Name</th>
                            <th>Order ID</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Transaction ID</th>
                            <th>Status</th>
                            <th>Payment Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($payment['payment_id']); ?></td>
                                <td><?php echo htmlspecialchars($payment['username']); ?></td>
                                <td><?php echo htmlspecialchars($payment['name']); ?></td>
                                <td><?php echo htmlspecialchars($payment['order_id']); ?></td>
                                <td><?php echo htmlspecialchars(number_format($payment['amount'], 2)); ?></td>
                                <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                <td><?php echo htmlspecialchars($payment['transaction_id'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($payment['status']); ?></td>
                                <td><?php echo htmlspecialchars($payment['payment_date']); ?></td>
                                <td>
                                    <a href="edit_payment.php?id=<?php echo htmlspecialchars($payment['payment_id']); ?>" class="button">Edit</a>
                                    <a href="?delete=1&id=<?php echo htmlspecialchars($payment['payment_id']); ?>" class="button delete-btn" onclick="return confirm('Are you sure?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>