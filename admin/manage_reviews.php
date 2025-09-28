<?php
include '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$stmt = $pdo->query("
    SELECT r.*, u.username, p.name AS product_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    JOIN products p ON r.product_id = p.id
    ORDER BY r.created_at DESC
");
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<h1 style="margin-top:100px;">Manage Reviews</h1>
<table border="1">
    <tr>
        <th>ID</th>
        <th>User</th>
        <th>Product</th>
        <th>Rating</th>
        <th>Comment</th>
        <th>Created At</th>
        <th>Actions</th>
    </tr>
    <?php foreach ($reviews as $review): ?>
        <tr>
            <td><?php echo $review['id']; ?></td>
            <td><?php echo htmlspecialchars($review['username']); ?></td>
            <td><?php echo htmlspecialchars($review['product_name']); ?></td>
            <td><?php echo $review['rating']; ?>/5</td>
            <td><?php echo htmlspecialchars($review['comment']); ?></td>
            <td><?php echo $review['created_at']; ?></td>
            <td>
                <a href="edit_review.php?id=<?php echo $review['id']; ?>">Edit</a> |
                <a href="delete_review.php?id=<?php echo $review['id']; ?>" onclick="return confirm('Are you sure?');">Delete</a>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
<?php include '../includes/footer.php'; ?>