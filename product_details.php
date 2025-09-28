<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_GET['product_id'])) {
    header("Location: index.php");
    exit;
}

$product_id = (int)$_GET['product_id'];

try {
    $stmt = $pdo->prepare("
        SELECT p.product_id, p.name, p.description, p.price, p.image, p.stock, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.category_id
        WHERE p.product_id = ?
    ");
    $stmt->execute([$product_id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        header("Location: index.php");
        exit;
    }
} catch (Exception $e) {
    error_log('Product details error: ' . $e->getMessage());
    header("Location: index.php");
    exit;
}

include 'includes/header.php';
?>

<div class="container">
    <h2><?php echo htmlspecialchars($product['name']); ?></h2>
    <div class="product-details">
        <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="max-width: 300px; height: auto;">
        <div class="product-info">
            <p><strong>Category:</strong> <?php echo htmlspecialchars($product['category_name'] ?: 'No Category'); ?></p>
            <p><strong>Price:</strong> $<?php echo number_format($product['price'], 2); ?></p>
            <p><strong>Description:</strong> <?php echo htmlspecialchars($product['description'] ?: 'No description available.'); ?></p>
            <p><strong>Stock:</strong> <?php echo $product['stock']; ?></p>
            <?php if (isset($_SESSION['user_id'])): ?>
                <button class="button" onclick="addToCart(<?php echo $product['product_id']; ?>)">Add to Cart</button>
                <button class="button" onclick="addToWishlist(<?php echo $product['product_id']; ?>)">Add to Wishlist</button>
            <?php else: ?>
                <div class="class">
             <a href="login.php" class="btn">Log in </a>
             <p>to add to cart or wishlist.
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>