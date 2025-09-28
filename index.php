<?php
session_start();
require_once 'includes/db_connect.php';

$featured_products = [];

try {
    // Fetch featured products (latest 4 products)
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name 
        FROM products p 
        JOIN categories c ON p.category_id = c.category_id 
        ORDER BY p.created_at DESC 
        LIMIT 4
    ");
    $stmt->execute();
    $featured_products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Featured products fetch error: ' . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Classic Vogue</title>
    <link rel="stylesheet" href="css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
<?php include 'includes/header.php'; ?>

<div id="top">
    <div class="hero-section">
        <h1>Welcome to Classic Vogue</h1>
        <p>Explore our latest collection of stylish clothing.</p>
        <div class="button">
            <a href="products.php">Shop Now</a>
        </div>
    </div>
</div>

<div class="featured-products">
    <h2>Featured Products</h2>
    <?php if (empty($featured_products)): ?>
        <p>No products available.</p>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($featured_products as $product): ?>
                <div class="product-card">
                    <img src="images/<?php echo htmlspecialchars($product['image']); ?>" 
                         alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p>Category: <?php echo htmlspecialchars($product['category_name']); ?></p>
                    <p>$<?php echo number_format($product['price'], 2); ?></p>
                    <a href="product_details.php?product_id=<?php echo htmlspecialchars($product['product_id']); ?>">View Details</a>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <button onclick="addToCart(<?php echo htmlspecialchars($product['product_id']); ?>)">Add to Cart</button>
                        <button onclick="addToWishlist(<?php echo htmlspecialchars($product['product_id']); ?>)">Add to Wishlist</button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<subsection id="designation">
    <div class="name">
        <div class="contactus">
            <p>Behind the Glam: Stories from the Studio</p>
        </div>
        <h1>LATEST FROM THE BLOG</h1>
        <div class="person">
            <div class="person1">
                <img src="images/pic3.jpg" alt="Top Party Trends">
                <h3>Top Party Trends to follow for 2025</h3>
                <p>From glittery gowns to satin co-ords, explore the hottest styles that are lighting up the party scene this year.</p>
            </div>
            <div class="person1">
                <img src="images/pic2.jpg" alt="Style One Dress">
                <h3>How to Style One Dress, Three Ways</h3>
                <p>Maximize your party wardrobe with smart styling tips to transform one dress into three unique looks.</p>
            </div>
            <div class="person1">
                <img src="images/pic4.jpg" alt="Crimson Party Dress">
                <h3>Unleash Your Inner Diva with This Crimson Party Dress</h3>
                <p>Turn heads and steal the spotlight with this stunning crimson party dress. This dress features a rich, deep red hue.</p>
            </div>
            <div class="person1">
                <img src="images/pic5.jpg" alt="Black Party Dress">
                <h3>Elegance in Black: The Ultimate Party</h3>
                <p>Make heads turn in this sleek black dress—perfect for any evening event. Bold, classy, and effortlessly chic.</p>
            </div>
        </div>
    </div>
</subsection>

<?php include 'includes/footer.php'; ?>
</body>
</html>