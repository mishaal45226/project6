<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$errors = [];
$success = '';
$addresses = [];
$default_address = [];

try {
    // Fetch the most recent address as default
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $default_address = $stmt->fetch(PDO::FETCH_ASSOC);

    // Fetch all addresses
    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = :user_id ORDER BY created_at DESC");
    $stmt->execute([':user_id' => $_SESSION['user_id']]);
    $addresses = $stmt->fetchAll();

    // Generate CSRF token if not set
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // Handle delete request (POST for security)
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete']) && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
        $delete_id = (int)$_POST['delete'];
        
        // Use a transaction to ensure data consistency
        $pdo->beginTransaction();
        try {
            // Step 1: Delete order_items linked to orders that use this address
            $stmt = $pdo->prepare("DELETE FROM order_items WHERE order_id IN (SELECT order_id FROM orders WHERE address_id = :address_id)");
            $stmt->execute([':address_id' => $delete_id]);
            error_log("Deleted order_items for address_id $delete_id.");

            // Step 2: Delete orders that use this address
            $stmt = $pdo->prepare("DELETE FROM orders WHERE address_id = :address_id");
            $stmt->execute([':address_id' => $delete_id]);
            error_log("Deleted orders for address_id $delete_id.");

            // Step 3: Delete the address
            $stmt = $pdo->prepare("DELETE FROM addresses WHERE address_id = :id AND user_id = :user_id");
            $stmt->execute([':id' => $delete_id, ':user_id' => $_SESSION['user_id']]);
            if ($stmt->rowCount() > 0) {
                $pdo->commit();
                $success = 'Address deleted successfully.';
                error_log("Successfully deleted address_id $delete_id for user_id {$_SESSION['user_id']}.");
            } else {
                $pdo->rollBack();
                $errors[] = 'Address not found or you do not have permission to delete it.';
                error_log("Failed to delete address_id $delete_id: No rows affected.");
            }

            // Refresh data after deletion
            $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $default_address = $stmt->fetch(PDO::FETCH_ASSOC);

            $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = :user_id ORDER BY created_at DESC");
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $addresses = $stmt->fetchAll();
        } catch (PDOException $e) {
            $pdo->rollBack();
            error_log("Delete error for address_id $delete_id: " . $e->getMessage());
            $errors[] = 'Failed to delete address: ' . $e->getMessage();
        }
    }
} catch (Exception $e) {
    error_log('Addresses fetch error: ' . $e->getMessage());
    $errors[] = 'Failed to load addresses: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Addresses - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h2>Your Addresses</h2>
        <?php if (!empty($errors)): ?>
            <div class="error">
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

        <div class="address-container">
            <h3>Default Address</h3>
            <?php if ($default_address): ?>
                <div class="default-address">
                    <p><strong>Address Line 1:</strong> <?php echo htmlspecialchars($default_address['address_line1']); ?></p>
                    <p><strong>Address Line 2:</strong> <?php echo htmlspecialchars($default_address['address_line2'] ?? 'N/A'); ?></p>
                    <p><strong>City:</strong> <?php echo htmlspecialchars($default_address['city']); ?></p>
                    <p><strong>State:</strong> <?php echo htmlspecialchars($default_address['state']); ?></p>
                    <p><strong>Postal Code:</strong> <?php echo htmlspecialchars($default_address['postal_code']); ?></p>
                    <p><strong>Country:</strong> <?php echo htmlspecialchars($default_address['country']); ?></p>
                    <p><strong>Created At:</strong> <?php echo htmlspecialchars($default_address['created_at']); ?></p>
                </div>
                <a href="order_details.php?edit=<?php echo htmlspecialchars($default_address['address_id']); ?>" class="button">Edit</a>
                <a href="checkout.php?use_address=<?php echo htmlspecialchars($default_address['address_id']); ?>" class="button use-btn">Use for Checkout</a>
            <?php else: ?>
                <p>No default address set.</p>
            <?php endif; ?>
        </div>

        <div class="address-container">
            <h3>All Addresses</h3>
            <?php if (!empty($addresses)): ?>
                <table class="address-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Address Line 1</th>
                            <th>Address Line 2</th>
                            <th>City</th>
                            <th>State</th>
                            <th>Postal Code</th>
                            <th>Country</th>
                            <th>Created At</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($addresses as $address): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($address['address_id']); ?></td>
                                <td><?php echo htmlspecialchars($address['address_line1']); ?></td>
                                <td><?php echo htmlspecialchars($address['address_line2'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($address['city']); ?></td>
                                <td><?php echo htmlspecialchars($address['state']); ?></td>
                                <td><?php echo htmlspecialchars($address['postal_code']); ?></td>
                                <td><?php echo htmlspecialchars($address['country']); ?></td>
                                <td><?php echo htmlspecialchars($address['created_at']); ?></td>
                                <td>
                                    <form method="post" class="delete-form">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                                        <input type="hidden" name="delete" value="<?php echo htmlspecialchars($address['address_id']); ?>">
                                        <button type="submit" class="delete-btn" onclick="return confirm('Are you sure you want to delete this address?');">Delete</button>
                                    </form>
                                    <?php if ($address['address_id'] != ($default_address['address_id'] ?? 0)): ?>
                                        <a href="order_details.php?edit=<?php echo htmlspecialchars($address['address_id']); ?>" class="button">Edit</a>
                                        <a href="checkout.php?use_address=<?php echo htmlspecialchars($address['address_id']); ?>" class="button use-btn">Use for Checkout</a>
                                    <?php else: ?>
                                        <span>(Default)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No additional addresses found.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>