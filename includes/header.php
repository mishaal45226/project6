<?php
session_start();
require_once 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classic Vogue</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Saira:wght@400;700&family=Inter:wght@400&display=swap" rel="stylesheet">
    <script src="js/script.js" defer></script>
</head>
<body>
    <header>
        <nav class="navbar">
            <div class="brand">
                <a href="index.php" class="brand-name">Classic Vogue</a>
            </div>
            <ul class="nav-links">
                <li><a href="/clothing_ecommerce/index.php">Home</a></li>
                <li><a href="/clothing_ecommerce/products.php">Products</a></li>
                <?php
                // Fetch categories for dropdown
                $stmt = $pdo->query("SELECT * FROM categories");
                $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($categories)): ?>
                    <li class="dropdown">
                        <a href="#" class="dropbtn">Categories <i class="fa fa-caret-down"></i></a>
                        <div class="dropdown-content">
                            <?php foreach ($categories as $category): ?>
                                <a href="products.php?category_id=<?php echo $category['category_id']; ?>">
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </li>
                <?php endif; ?>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li><a href="/clothing_ecommerce/cart.php">Cart <i class="fa fa-shopping-cart"></i></a></li>
                    <li><a href="/clothing_ecommerce/wishlist.php">Wishlist <i class="fa fa-heart"></i></a></li>
                    <li><a href="/clothing_ecommerce/orders.php">Orders</a></li>
                    <li><a href="/clothing_ecommerce/addresses.php">Addresses</a></li>
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                        <li><a href="/clothing_ecommerce/admin/dashboard.php">Admin Dashboard</a></li>
                    <?php endif; ?>
                    <li><a href="/clothing_ecommerce/logout.php">Logout</a></li>
                <?php else: ?>
                    <li><a href="/clothing_ecommerce/login.php">Login</a></li>
                    <li><a href="/clothing_ecommerce/register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>