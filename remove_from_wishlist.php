<?php
session_start();
require_once 'includes/db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wishlist_id'])) {
    $wishlist_id = (int)$_POST['wishlist_id'];
    $stmt = $pdo->prepare("DELETE FROM wishlist WHERE wishlist_id = ? AND user_id = ?");
    $stmt->execute([$wishlist_id, $_SESSION['user_id']]);
}

header("Location: wishlist.php");
exit;
?>