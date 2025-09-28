<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// CSRF Protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (!isset($_GET['id'])) {
    header("Location: manage_products.php");
    exit();
}

$errors = [];
$product = null;

try {
    $stmt = $pdo->prepare("SELECT product_id, name FROM products WHERE product_id = ?");
    $stmt->execute([$_GET['id']]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$product) {
        header("Location: manage_products.php");
        exit();
    }
} catch (PDOException $e) {
    error_log('Product fetch error: ' . $e->getMessage());
    header("Location: manage_products.php?error=fetch_failed");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['csrf_token']) && $_POST['csrf_token'] === $_SESSION['csrf_token']) {
    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->execute([$_GET['id']]);
        if ($stmt->rowCount() === 0) {
            throw new Exception("No product deleted, possibly already removed.");
        }
        header("Location: manage_products.php?success=2");
        exit();
    } catch (Exception $e) {
        error_log('Product delete error: ' . $e->getMessage());
        $errors[] = "Failed to delete product. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete Product - Classic Vogue</title>
    <link rel="stylesheet" href="../css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .container { margin-top: 20px; }
        .errors { margin-bottom: 20px; padding: 10px; color: red; }
        form { margin-bottom: 15px; }
        button { padding: 10px 20px; background-color: #dc3545; color: white; border: none; cursor: pointer; }
        button:hover { background-color: #c82333; }
        a { display: block; color: #007BFF; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h1>Delete Product</h1>
        <?php if (!empty($errors)): ?>
            <div class="errors">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <p>Are you sure you want to delete the product "<strong><?php echo htmlspecialchars($product['name']); ?></strong>" (ID: <?php echo htmlspecialchars($product['product_id']); ?>)?</p>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
            <button type="submit">Yes, Delete Product</button>
        </form>
        <a href="manage_products.php">Cancel</a>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>