<?php
include 'includes/header.php';
$category_id = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$query = "SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON p.category_id = c.category_id";
if ($category_id) {
    $query .= " WHERE p.category_id = ?";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$category_id]);
} else {
    $stmt = $pdo->query($query);
}
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
?>
<h1 style="padding-top:100px; padding-left:50px;">Products</h1>
<div class="product-grid">
    <?php foreach ($products as $product): ?>
        <div class="product-card">
            <img src="images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
            <p>Category: <?php echo htmlspecialchars($product['category_name']); ?></p>
            <p>$<?php echo number_format($product['price'], 2); ?></p>
            <a href="product_details.php?product_id=<?php echo $product['product_id']; ?>">View Details</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <button onclick="addToCart(<?php echo $product['product_id']; ?>)">Add to Cart</button>
                <button onclick="addToWishlist(<?php echo $product['product_id']; ?>)">Add to Wishlist</button>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
<?php include 'includes/footer.php'; ?>