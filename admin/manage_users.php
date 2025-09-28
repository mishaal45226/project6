<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Initialize variables
$error_message = '';
$success_message = '';

try {
    $stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Error fetching users: ' . $e->getMessage());
    $users = [];
    $error_message = 'Unable to fetch users due to a database error: ' . $e->getMessage();
}

$error_message = isset($_GET['error']) ? urldecode($_GET['error']) : $error_message;
$success_message = isset($_GET['success']) ? urldecode($_GET['success']) : $success_message;

// Temporary debug output
if (!empty($error_message)) {
    error_log("Debug: Error message set to: $error_message");
}
if (empty($users)) {
    error_log("Debug: No users fetched or query failed.");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Classic Vogue Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .container {
            max-width: 1200px;
            margin: 100px auto 0;
            padding: 20px;
        }
        .container h2{
            position:relative;
            right:100px;
        }

        .review-table {
            width: 100%;
            min-width: 1000px; /* Added to ensure minimum table width */
            border-collapse: collapse;
            margin: 10px 0;
        }

        .review-table th, .review-table td {
            border: 1px solid #ddd;
            padding: 12px; /* Increased from 8px for wider cells */
            text-align: left;
        }

        .review-table th {
            background-color: #f2f2f2;
            color: black;
        }

        .button {
            display: inline-block;
            padding: 6px 12px;
            background-color: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 4px;
            margin: 2px;
            white-space: nowrap;
            margin-bottom: 40px;
        }

        .button:hover {
            background-color: #0056b3;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .errors {
            background-color: #f8d7da;
            color: #721c24;
            padding: 10px;
            margin-bottom: 15px;
            border-radius: 5px;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
        }

        .action-buttons .button {
            flex-shrink: 0;
        }
        .review-table{
        position:relative;
        right:100px;
}

        /* Optional: Set minimum widths for specific columns */
        .review-table th:nth-child(4), .review-table td:nth-child(4) { /* Email column */
            min-width: 200px;
        }
        .review-table th:nth-child(8), .review-table td:nth-child(8) { /* Actions column */
            min-width: 150px;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h2>Manage Users</h2>
        <?php if ($success_message): ?>
            <div class="success">
                <p><?php echo htmlspecialchars($success_message); ?></p>
            </div>
        <?php endif; ?>
        <?php if ($error_message): ?>
            <div class="errors">
                <p><?php echo htmlspecialchars($error_message); ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($users)): ?>
            <table class="review-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo $user['user_id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['phone']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo $user['created_at']; ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="edit_user.php?user_id=<?php echo $user['user_id']; ?>" class="button">Edit</a>
                                    <a href="delete_user.php?user_id=<?php echo $user['user_id']; ?>" class="button" onclick="return confirm('Are you sure?');">Delete</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No users found.</p>
        <?php endif; ?>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>