<?php
session_start();
require_once '../includes/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET['user_id']) || !is_numeric($_GET['user_id'])) {
    header("Location: manage_users.php?error=Invalid user ID.");
    exit();
}

$user_id = (int)$_GET['user_id'];

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) {
        header("Location: manage_users.php?error=User not found.");
        exit();
    }
} catch (PDOException $e) {
    error_log('Error fetching user_id ' . $user_id . ': ' . $e->getMessage());
    header("Location: manage_users.php?error=Failed to fetch user due to a database error.");
    exit();
}

$errors = [];
$success_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? '';
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($email) || empty($name) || empty($phone)) {
        $errors[] = "All fields except password are required.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }
    if (!in_array($role, ['user', 'admin'])) {
        $errors[] = "Invalid role selected.";
    }
    if (!empty($password) && strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long.";
    }

    // Check for duplicate username or email (excluding current user)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
    $stmt->execute([$username, $email, $user_id]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Username or email already exists.";
    }

    if (empty($errors)) {
        try {
            $update_data = [
                'username' => $username,
                'email' => $email,
                'name' => $name,
                'phone' => $phone,
                'role' => $role,
                'user_id' => $user_id
            ];
            if (!empty($password)) {
                $update_data['password'] = password_hash($password, PASSWORD_DEFAULT);
            } else {
                $update_data['password'] = $user['password']; // Keep existing password if not changed
            }

            $stmt = $pdo->prepare("UPDATE users SET username = ?, email = ?, name = ?, phone = ?, role = ?, password = ? WHERE user_id = ?");
            $stmt->execute([
                $update_data['username'],
                $update_data['email'],
                $update_data['name'],
                $update_data['phone'],
                $update_data['role'],
                $update_data['password'],
                $update_data['user_id']
            ]);
            $success_message = "User updated successfully.";
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit User - Classic Vogue Admin</title>
    <link rel="stylesheet" href="../css/style.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    <div class="container">
        <h2>Edit User #<?php echo $user['user_id']; ?></h2>
        <?php if ($success_message): ?>
            <div class="success">
                <p><?php echo htmlspecialchars($success_message); ?></p>
            </div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="errors">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?php echo htmlspecialchars($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <form method="POST" style="max-width: 500px; margin: 0 auto;">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            
            <label for="email">Email</label>
            <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
            
            <label for="name">Name</label>
            <input type="text" name="name" id="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
            
            <label for="phone">Phone</label>
            <input type="text" name="phone" id="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
            
            <label for="password">Password (leave blank to keep current)</label>
            <input type="password" name="password" id="password">
            
            <label for="role">Role</label>
            <select name="role" id="role" required>
                <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
            </select>
            
            <button type="submit" class="button">Update User</button>
        </form>
        <a href="manage_users.php" class="button" style="display: inline-block; margin-top: 10px;">Back to Users</a>
    </div>
    <?php include '../includes/footer.php'; ?>
</body>
</html>