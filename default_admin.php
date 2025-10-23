<?php
require_once 'config.php';

// Check connection
if (!$mysqli) {
    die("Connection failed: " . mysqli_connect_error());
}

// Define default admin credentials
$full_name = "System Administrator";
$school_email = "admin@feuroosevelt.edu.ph";
$password = password_hash("admin123", PASSWORD_DEFAULT);
$role = "Admin";

// Check if the admin already exists
$stmt = $mysqli->prepare("SELECT id FROM users WHERE school_email = ?");
$stmt->bind_param("s", $school_email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    echo "✅ Admin account already exists.<br>";
} else {
    // Insert admin record
    $stmt = $mysqli->prepare("INSERT INTO users (full_name, school_email, password, role, certified) VALUES (?, ?, ?, ?, 1)");
    $stmt->bind_param("ssss", $full_name, $school_email, $password, $role);

    if ($stmt->execute()) {
        echo "✅ Default Admin account created successfully!<br>";
        echo "📧 Email: " . $school_email . "<br>";
        echo "🔑 Password: admin123<br>";
    } else {
        echo "❌ Error creating admin account: " . $stmt->error;
    }
}

$stmt->close();
$mysqli->close();
?>
