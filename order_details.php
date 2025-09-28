<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$errors = [];
$user_data = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address_line1 = trim($_POST['address_line1'] ?? '');
    $address_line2 = trim($_POST['address_line2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');

    error_log('Received POST data: name=' . $name . ', email=' . $email . ', phone=' . $phone . ', address_line1=' . $address_line1);

    if (empty($name) || empty($email) || empty($phone) || empty($address_line1) || empty($city) || empty($state) || empty($postal_code) || empty($country)) {
        $errors[] = 'All fields are required.';
        error_log('Validation failed: All fields are required.');
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
        error_log('Validation failed: Invalid email format for ' . $email);
    }

    if (empty($errors)) {
        try {
            error_log('Attempting to update user for user_id: ' . $_SESSION['user_id']);
            // Fetch current user email to avoid duplicate updates
            $stmt = $pdo->prepare("SELECT email, phone FROM users WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $current_user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Update user, but only email/phone if changed
            $params = [':name' => $name, ':user_id' => $_SESSION['user_id']];
            $query = "UPDATE users SET name = :name";
            if ($current_user['email'] !== $email) {
                $query .= ", email = :email";
                $params[':email'] = $email;
            }
            if ($current_user['phone'] !== $phone) {
                $query .= ", phone = :phone";
                $params[':phone'] = $phone;
            }
            $query .= " WHERE user_id = :user_id";
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            error_log('User update attempted, result: ' . ($stmt->rowCount() ? 'success' : 'no changes') . ' for user_id: ' . $_SESSION['user_id']);

            // Check if user already has an address
            $stmt = $pdo->prepare("SELECT address_id FROM addresses WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 1");
            $stmt->execute([':user_id' => $_SESSION['user_id']]);
            $existing_address = $stmt->fetch();

            $address_id = null;
            if ($existing_address) {
                error_log('Updating existing address with address_id: ' . $existing_address['address_id']);
                $stmt = $pdo->prepare("UPDATE addresses SET address_line1 = :address_line1, address_line2 = :address_line2, city = :city, state = :state, postal_code = :postal_code, country = :country, created_at = NOW() WHERE address_id = :address_id");
                $stmt->execute([
                    ':address_line1' => $address_line1,
                    ':address_line2' => $address_line2,
                    ':city' => $city,
                    ':state' => $state,
                    ':postal_code' => $postal_code,
                    ':country' => $country,
                    ':address_id' => $existing_address['address_id']
                ]);
                $address_id = $existing_address['address_id'];
                error_log('Address update attempted, result: ' . ($stmt->rowCount() ? 'success' : 'failed') . ' for address_id: ' . $address_id);
            } else {
                error_log('Inserting new address for user_id: ' . $_SESSION['user_id']);
                $stmt = $pdo->prepare("INSERT INTO addresses (user_id, address_line1, address_line2, city, state, postal_code, country) VALUES (:user_id, :address_line1, :address_line2, :city, :state, :postal_code, :country)");
                $stmt->execute([
                    ':user_id' => $_SESSION['user_id'],
                    ':address_line1' => $address_line1,
                    ':address_line2' => $address_line2,
                    ':city' => $city,
                    ':state' => $state,
                    ':postal_code' => $postal_code,
                    ':country' => $country
                ]);
                $address_id = $pdo->lastInsertId();
                error_log('Address insert attempted, new address_id: ' . $address_id . ', rows affected: ' . $stmt->rowCount());
            }

            if (!$address_id) {
                throw new Exception('Failed to obtain a valid address_id.');
            }

            $_SESSION['order_details'] = ['name' => $name, 'email' => $email, 'phone' => $phone, 'address_id' => $address_id];
            error_log('Verified session order_details before redirect: ' . print_r($_SESSION['order_details'], true));
            error_log('Redirecting to checkout.php for user_id: ' . $_SESSION['user_id']);
            header('Location: checkout.php');
            exit();
        } catch (Exception $e) {
            error_log('Order details save error: ' . $e->getMessage());
            $errors[] = 'Failed to save details: ' . $e->getMessage();
        }
    } else {
        $user_data = ['name' => $name, 'email' => $email, 'phone' => $phone, 'address_line1' => $address_line1, 'address_line2' => $address_line2, 'city' => $city, 'state' => $state, 'postal_code' => $postal_code, 'country' => $country];
        error_log('Staying on order_details.php due to errors: ' . print_r($errors, true));
    }
}

try {
    $stmt = $pdo->prepare("SELECT name, email, phone FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("SELECT * FROM addresses WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $address = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('User/address fetch error: ' . $e->getMessage());
    $user = [];
    $address = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <div class="container">
        <h2>Enter Order Details</h2>
        <?php if (!empty($errors)): ?>
            <div style="color: red;">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <form action="order_details.php" method="post">
            <div>
                <label for="name">Full Name *</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name'] ?? $user_data['name'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="email">Email *</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? $user_data['email'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="phone">Phone *</label>
                <input type="tel" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? $user_data['phone'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="address_line1">Address Line 1 *</label>
                <input type="text" id="address_line1" name="address_line1" value="<?php echo htmlspecialchars($address['address_line1'] ?? $user_data['address_line1'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="address_line2">Address Line 2</label>
                <input type="text" id="address_line2" name="address_line2" value="<?php echo htmlspecialchars($address['address_line2'] ?? $user_data['address_line2'] ?? ''); ?>">
            </div>
            <div>
                <label for="city">City *</label>
                <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($address['city'] ?? $user_data['city'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="state">State *</label>
                <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($address['state'] ?? $user_data['state'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="postal_code">Postal Code *</label>
                <input type="text" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($address['postal_code'] ?? $user_data['postal_code'] ?? ''); ?>" required>
            </div>
            <div>
                <label for="country">Country *</label>
                <input type="text" id="country" name="country" value="<?php echo htmlspecialchars($address['country'] ?? $user_data['country'] ?? ''); ?>" required>
            </div>
            <button type="submit">Proceed to Checkout</button>
            <a href="cart.php" class="button">Back to Cart</a>
        </form>
    </div>
    <?php include 'includes/footer.php'; ?>
</body>
</html>