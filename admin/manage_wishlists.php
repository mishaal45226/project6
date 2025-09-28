<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$success = '';

if (isset($_GET['success'])) {
    $success = $_GET['success'];
}
if (isset($_GET['error'])) {
    $errors[] = $_GET['error'];
}

try {
    $stmt = $pdo->query("
        SELECT w.*, u.username, p.name AS product_name 
        FROM wishlist w 
        JOIN users u ON w.user_id = u.user_id 
        JOIN products p ON w.product_id = p.product_id
        ORDER BY w.created_at DESC
    ");
    $wishlists = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Wishlist fetch error: ' . $e->getMessage());
    $wishlists = [];
    $errors[] = 'Unable to fetch wishlists due to a database error: ' . htmlspecialchars($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Wishlists - Classic Vogue Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        /* Container styling */
        .container {
            padding: 20px;
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Error and success messages */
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

        /* Table container for horizontal scrolling */
        .table-container {
            overflow-x: auto;
            max-width: 100%;
        }

        /* General table styling */
        .review-table {
            width: 100%;
            border-collapse: collapse;
            margin: 10px 0;
            table-layout: fixed;
        }

        .review-table th,
        .review-table td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
            overflow: hidden;
            text-overflow: ellipsis;
            color:black;
        }

        .review-table th {
            background-color: #f2f2f2;
        }

        /* Button styling */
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

        /* Column widths for manage_wishlists.php */
        .review-table th:nth-child(1),
        .review-table td:nth-child(1) {
            width: 10%; /* ID */
        }

        .review-table th:nth-child(2),
        .review-table td:nth-child(2) {
            width: 20%; /* User */
        }

        .review-table th:nth-child(3),
        .review-table td:nth-child(3) {
            width: 30%; /* Product */
        }

        .review-table th:nth-child(4),
        .review-table td:nth-child(4) {
            width: 20%; /* Created At */
        }

        .review-table th:nth-child(5),
        .review-table td:nth-child(5) {
            width: 20%; /* Actions */
            min-width: 100px;
            text-align: center;
            white-space: nowrap;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h2>Manage Wishlists</h2>

        <?php if (!empty($errors)): ?>
            <div class="errors">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="success">
                <p><?php echo htmlspecialchars($success); ?></p>
            </div>
        <?php endif; ?>

        <?php if (empty($wishlists)): ?>
            <p>No wishlist entries found.</p>
        <?php else: ?>
            <div class="table-container">
                <table class="review-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Product</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($wishlists as $wishlist): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($wishlist['wishlist_id']); ?></td>
                                <td><?php echo htmlspecialchars($wishlist['username']); ?></td>
                                <td><?php echo htmlspecialchars($wishlist['product_name']); ?></td>
                                <td><?php echo htmlspecialchars($wishlist['created_at']); ?></td>
                                <td>
                                    <a href="delete_wishlist.php?id=<?php echo $wishlist['wishlist_id']; ?>" class="button" onclick="return confirm('Are you sure you want to delete this wishlist entry?');">Delete</a>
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