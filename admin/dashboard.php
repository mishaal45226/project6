
<?php
include '../includes/header.php';
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

?>
]
<style>
.manage{
    display:flex;
    justify-content:space-evenly;
    list-style:none;
    padding-top:200px;
    color:#6A4E97;
}
.manage a{
        text-decoration:none;
        font-size:20px;

}
.manage a:hover{
    background-color:#6A4E97;
    color:white;
}
</style>
<h1 style="margin-top:100px; margin-left:50px;">Admin Dashboard</h1>

<p style="margin-left:50px;">Welcome, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin'); ?>!</p>
<ul class="manage">

    <li><a href="manage_users.php">Manage Users</a></li>
    <li><a href="manage_categories.php">Manage Categories</a></li>
    <li><a href="manage_products.php">Manage Products</a></li>
    <li><a href="manage_orders.php">Manage Orders</a></li>
    <li><a href="manage_payments.php">Manage Payments</a></li>
    <li><a href="manage_wishlists.php">Manage Wishlists</a></li>
    <li><a href="manage_addresses.php">Manage Addresses</a></li>
</ul>
<?php include '../includes/footer.php'; ?>