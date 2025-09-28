<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: manage_addresses.php");
    exit();
}

$stmt = $pdo->prepare("SELECT a.*, u.name, u.email, u.phone FROM addresses a JOIN users u ON a.user_id = u.user_id WHERE a.address_id = ?");
$stmt->execute([$_GET['id']]);
$address = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$address) {
    header("Location: manage_addresses.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address_line1 = trim($_POST['address_line1']);
    $address_line2 = trim($_POST['address_line2']);
    $city = trim($_POST['city']);
    $state = trim($_POST['state']);
    $postal_code = trim($_POST['postal_code']);
    $country = trim($_POST['country']);
    $errors = [];
    if (empty($name)) $errors[] = "Name is required.";
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Valid email is required.";
    if (empty($phone)) $errors[] = "Phone number is required.";
    if (empty($address_line1)) $errors[] = "Address Line 1 is required.";
    if (empty($city)) $errors[] = "City is required.";
    if (empty($state)) $errors[] = "State is required.";
    if (empty($postal_code)) $errors[] = "Postal Code is required.";
    if (empty($country)) $errors[] = "Country is required.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE addresses 
                SET address_line1 = ?, address_line2 = ?, city = ?, state = ?, postal_code = ?, country = ?
                WHERE address_id = ?
            ");
            $stmt->execute([$address_line1, $address_line2, $city, $state, $postal_code, $country, $_GET['id']]);

            // Optional: Update user table (remove if not intended)
            $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE user_id = ?");
            $stmt->execute([$name, $email, $phone, $address['user_id']]);

            header("Location: manage_addresses.php?success=" . urlencode("Address updated successfully"));
            exit();
        } catch (PDOException $e) {
            error_log("Update error: " . $e->getMessage());
            $errors[] = "Database error: " . htmlspecialchars($e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Address - Classic Vogue Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .container {
            padding: 20px;
            max-width: 600px;
            margin: 0 auto;
        }
        label {
            display: block;
            margin: 10px 0 5px;
        }
        input, textarea {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
        }
        button {
            padding: 10px 20px;
            background-color: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        button:hover {
            background-color: #0056b3;
        }
        a {
            display: inline-block;
            margin-top: 10px;
            color: #007bff;
            text-decoration: none;
        }
        a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h1>Edit Address</h1>
        <?php if (!empty($errors)): ?>
            <ul style="color: red;">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <form method="POST">
            <label>Full Name</label>
            <input type="text" name="name" value="<?php echo htmlspecialchars($address['name']); ?>" required>
            <label>Email</label>
            <input type="email" name="email" value="<?php echo htmlspecialchars($address['email']); ?>" required>
            <label>Phone Number</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($address['phone']); ?>" required>
            <label>Address Line 1</label>
            <input type="text" name="address_line1" value="<?php echo htmlspecialchars($address['address_line1']); ?>" required>
            <label>Address Line 2</label>
            <input type="text" name="address_line2" value="<?php echo htmlspecialchars($address['address_line2'] ?? ''); ?>">
            <label>City</label>
            <input type="text" name="city" value="<?php echo htmlspecialchars($address['city']); ?>" required>
            <label>State</label>
            <input type="text" name="state" value="<?php echo htmlspecialchars($address['state']); ?>" required>
            <label>Postal Code</label>
            <input type="text" name="postal_code" value="<?php echo htmlspecialchars($address['postal_code']); ?>" required>
            <label>Country</label>
            <input type="text" name="country" value="<?php echo htmlspecialchars($address['country']); ?>" required>
            <button type="submit">Update Address</button>
        </form>
        <a href="manage_addresses.php">Back to Addresses</a>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>