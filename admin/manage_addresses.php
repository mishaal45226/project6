<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$errors = [];
$addresses = [];

try {
    $stmt = $pdo->query("
        SELECT a.*, u.username, u.name, u.email, u.phone
        FROM addresses a 
        JOIN users u ON a.user_id = u.user_id
        ORDER BY a.created_at ASC
    ");
    $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Addresses fetch error: " . $e->getMessage());
    $errors[] = "Unable to fetch addresses due to a database error: " . htmlspecialchars($e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Addresses - Classic Vogue Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .container {
            padding: 20px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .errors {
            padding: 10px;
            margin-bottom: 15px;
            background-color: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
            border-radius: 4px;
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

        table th:nth-child(1), table td:nth-child(1) { min-width: 40px; } /* ID */
        table th:nth-child(2), table td:nth-child(2) { min-width: 120px; } /* User */
        table th:nth-child(3), table td:nth-child(3) { min-width: 100px; } /* Name */
        table th:nth-child(4), table td:nth-child(4) { min-width: 200px; } /* Email */
        table th:nth-child(5), table td:nth-child(5) { 
            min-width: 120px; 
            white-space: nowrap; 
        } /* Phone */
        table th:nth-child(6), table td:nth-child(6) { 
            min-width: 150px; 
        } /* Address Line 1 */
        table th:nth-child(6) { white-space: nowrap; } /* Address Line 1 header */
        table th:nth-child(7), table td:nth-child(7) { 
            min-width: 150px; 
        } /* Address Line 2 */
        table th:nth-child(7) { white-space: nowrap; } /* Address Line 2 header */
        table th:nth-child(8), table td:nth-child(8) { min-width: 100px; } /* City */
        table th:nth-child(9), table td:nth-child(9) { min-width: 100px; } /* State */
        table th:nth-child(10), table td:nth-child(10) { 
            min-width: 120px; 
        } /* Postal Code */
        table th:nth-child(10) { white-space: nowrap; } /* Postal Code header */
        table th:nth-child(11), table td:nth-child(11) { min-width: 100px; } /* Country */
        table th:nth-child(12), table td:nth-child(12) { 
            min-width: 150px; 
            white-space: nowrap; 
        } /* Created At */
        table th:nth-child(13), table td:nth-child(13) { 
            min-width: 150px; 
            text-align: center; 
            white-space: nowrap; 
        } /* Actions */
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h1>Manage Addresses</h1>

        <?php if (!empty($errors)): ?>
            <div class="errors">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($addresses)): ?>
            <p>No addresses found.</p>
        <?php else: ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Address Line 1</th>
                            <th>Address Line 2</th>
                            <th>City</th>
                            <th>State</th>
                            <th>Postal Code</th>
                            <th>Country</th>
                            <th>Created At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($addresses as $address): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($address['address_id']); ?></td>
                                <td><?php echo htmlspecialchars($address['username']); ?></td>
                                <td><?php echo htmlspecialchars($address['name']); ?></td>
                                <td><?php echo htmlspecialchars($address['email']); ?></td>
                                <td><?php echo htmlspecialchars($address['phone']); ?></td>
                                <td><?php echo htmlspecialchars($address['address_line1']); ?></td>
                                <td><?php echo htmlspecialchars($address['address_line2'] ?? ''); ?></td>
                                <td><?php echo htmlspecialchars($address['city']); ?></td>
                                <td><?php echo htmlspecialchars($address['state']); ?></td>
                                <td><?php echo htmlspecialchars($address['postal_code']); ?></td>
                                <td><?php echo htmlspecialchars($address['country']); ?></td>
                                <td><?php echo htmlspecialchars($address['created_at']); ?></td>
                                <td>
                                    <a href="edit_address.php?id=<?php echo htmlspecialchars($address['address_id']); ?>" class="button">Edit</a>
                                    <a href="delete_address.php?id=<?php echo htmlspecialchars($address['address_id']); ?>" class="button" onclick="return confirm('Are you sure?');">Delete</a>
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