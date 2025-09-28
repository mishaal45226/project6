<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['order_details'])) {
    header('Location: login.php');
    exit();
}

$errors = [];
$address_data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $address_line1 = trim($_POST['address_line1'] ?? '');
    $address_line2 = trim($_POST['address_line2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');

    // Validation
    if (empty($address_line1) || empty($city) || empty($state) || empty($postal_code) || empty($country)) {
        $errors[] = 'All fields are required.';
    } elseif (!preg_match('/^\d{5}(-\d{4})?$/', $postal_code)) {
        $errors[] = 'Invalid postal code format (e.g., 12345 or 12345-6789).';
    }

    if (empty($errors)) {
        try {
            // Update the existing address
            $stmt = $pdo->prepare("UPDATE addresses SET address_line1 = :address_line1, address_line2 = :address_line2, city = :city, state = :state, postal_code = :postal_code, country = :country, created_at = NOW() WHERE address_id = :address_id AND user_id = :user_id");
            $stmt->execute([
                ':address_line1' => $address_line1,
                ':address_line2' => $address_line2,
                ':city' => $city,
                ':state' => $state,
                ':postal_code' => $postal_code,
                ':country' => $country,
                ':address_id' => $_SESSION['order_details']['address_id'],
                ':user_id' => $_SESSION['user_id']
            ]);
            $address_id = $_SESSION['order_details']['address_id'];

            // Update session with confirmed address
            $_SESSION['order_details']['address_id'] = $address_id;
            error_log('Address updated successfully, redirecting to place_order.php with address_id: ' . $address_id);
            header('Location: place_order.php?address_id=' . $address_id);
            exit();
        } catch (Exception $e) {
            error_log('Address save error: ' . $e->getMessage());
            $errors[] = 'Failed to save address: ' . $e->getMessage();
        }
    } else {
        $address_data = ['address_line1' => $address_line1, 'address_line2' => $address_line2, 'city' => $city, 'state' => $state, 'postal_code' => $postal_code, 'country' => $country];
    }
}

try {
    if (!isset($_SESSION['order_details']['address_id']) || empty($_SESSION['order_details']['address_id'])) {
        error_log('No address_id in session for user_id: ' . $_SESSION['user_id']);
        header('Location: order_details.php?error=no_address');
        exit();
    }

    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE address_id = ? AND user_id = ?");
    $stmt->execute([$_SESSION['order_details']['address_id'], $_SESSION['user_id']]);
    $default_address = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$default_address) {
        error_log('Address not found for address_id: ' . $_SESSION['order_details']['address_id']);
        header('Location: order_details.php?error=no_address');
        exit();
    }
} catch (Exception $e) {
    error_log('Address fetch error: ' . $e->getMessage());
    header('Location: order_details.php?error=no_address');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Address Confirmation - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h2>Confirm Shipping Address</h2>
        <?php if (!empty($errors)): ?>
            <div style="color: red;">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form action="address_details.php" method="post">
            <div>
                <label for="address_line1">Address Line 1 *</label>
                <input type="text" id="address_line1" name="address_line1" value="<?php echo htmlspecialchars($default_address['address_line1'] ?? $address_data['address_line1'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="address_line2">Address Line 2</label>
                <input type="text" id="address_line2" name="address_line2" value="<?php echo htmlspecialchars($default_address['address_line2'] ?? $address_data['address_line2'] ?? ''); ?>">
            </div>
            <div>
                <label for="city">City *</label>
                <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($default_address['city'] ?? $address_data['city'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="state">State *</label>
                <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($default_address['state'] ?? $address_data['state'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="postal_code">Postal Code *</label>
                <input type="text" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($default_address['postal_code'] ?? $address_data['postal_code'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="country">Country *</label>
                <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($default_address['country'] ?? $address_data['country'] ?? ''); ?>" required>
            </div>
            <button type="submit">Confirm and Place Order</button>
            <a href="checkout.php" class="button">Back to Checkout</a>
        </form>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>