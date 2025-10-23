<?php
session_start();
include('config.php');


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$message = "";


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    
    $query = "SELECT password FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($hashed_password);
    $stmt->fetch();
    $stmt->close();

    
    if (!password_verify($current_password, $hashed_password)) {
        $message = "❌ Current password is incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $message = "⚠️ New passwords do not match.";
    } else {
        
        $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
        $update = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $conn->prepare($update);
        $stmt->bind_param("si", $new_hashed, $user_id);
        $stmt->execute();
        $stmt->close();

        $message = "✅ Password changed successfully!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Change Password - PeerConnect</title>
<link rel="stylesheet" href="style.css">
</head>
<body>

<div class="container">
    <h2>Change Password</h2>

    <?php if ($message): ?>
        <p style="color: red;"><?= $message ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <label>Current Password</label><br>
        <input type="password" name="current_password" required><br><br>

        <label>New Password</label><br>
        <input type="password" name="new_password" required><br><br>

        <label>Confirm New Password</label><br>
        <input type="password" name="confirm_password" required><br><br>

        <button type="submit">Change Password</button>
    </form>

    <br>
    <a href="dashboard.php">← Back to Dashboard</a>
</div>

</body>
</html>
