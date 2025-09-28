<?php
include '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: manage_reviews.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM reviews WHERE id = ?");
$stmt->execute([$_GET['id']]);
$review = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$review) {
    header("Location: manage_reviews.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rating = (int)$_POST['rating'];
    $comment = trim($_POST['comment']);
    $errors = [];
    if ($rating < 1 || $rating > 5) $errors[] = "Rating must be between 1 and 5.";
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ?");
            $stmt->execute([$rating, $comment, $_GET['id']]);
            header("Location: manage_reviews.php");
            exit();
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>
<h1>Edit Review</h1>
<?php if (!empty($errors)): ?>
    <ul style="color: red;">
        <?php foreach ($errors as $error): ?>
            <li><?php echo htmlspecialchars($error); ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
<form method="POST">
    <label>Rating</label>
    <select name="rating" required>
        <?php for ($i = 1; $i <= 5; $i++): ?>
            <option value="<?php echo $i; ?>" <?php echo $i == $review['rating'] ? 'selected' : ''; ?>><?php echo $i; ?></option>
        <?php endfor; ?>
    </select>
    <label>Comment</label>
    <textarea name="comment"><?php echo htmlspecialchars($review['comment']); ?></textarea>
    <button type="submit">Update Review</button>
</form>
<a href="manage_reviews.php">Back to Reviews</a>
<?php include '../includes/footer.php'; ?>