<?php
require_once 'config.php';
$errors = [];
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $user_id = trim($_POST['user_id'] ?? '');
    $name = trim($_POST['full_name'] ?? '');
    $email = strtolower(trim($_POST['school_email'] ?? ''));
    $role = $_POST['role'] ?? 'Student';
    $pass = $_POST['password'] ?? '';

    if(!$name || !$email || !$pass) $errors[] = 'Please complete required fields';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email';
    if(empty($errors)){
        $stmt = $mysqli->prepare("SELECT id FROM users WHERE school_email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute(); $stmt->store_result();
        if($stmt->num_rows > 0){
            $errors[] = 'Email already registered';
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt2 = $mysqli->prepare("INSERT INTO users (user_id, full_name, school_email, role, password) VALUES (?,?,?,?,?)");
            $stmt2->bind_param("sssss", $user_id, $name, $email, $role, $hash);
            if($stmt2->execute()){
                $new_user_id = $stmt2->insert_id;
                if($role === 'Student'){
                    $p = $mysqli->prepare("INSERT INTO students (user_id) VALUES (?)");
                    $p->bind_param("i",$new_user_id); $p->execute(); $p->close();
                } else if($role === 'StudentTutor'){
                    $p = $mysqli->prepare("INSERT INTO student_tutors (user_id) VALUES (?)");
                    $p->bind_param("i",$new_user_id); $p->execute(); $p->close();
                }
                header("Location: login.php?registered=1");
                exit;
            } else $errors[] = 'Registration failed';
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Register</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="header">
    <div class="logo">FR</div>
    <div><div class="title">Create Account</div><div class="lead">Register as Student or StudentTutor</div></div>
  </div>

  <form method="post" class="form">
    <?php if($errors): ?><div class="card" style="background:rgba(255,0,0,0.12)"><?php foreach($errors as $e) echo "<div>$e</div>"; ?></div><?php endif; ?>

    <label>User ID (optional)</label>
    <input type="text" name="user_id" placeholder="e.g. 2025-01-0001">
    <label>Full name</label>
    <input type="text" name="full_name" required>
    <label>School email</label>
    <input type="email" name="school_email" required>
    <label>Role</label>
    <select name="role"><option>Student</option><option>StudentTutor</option></select>
    <label>Password</label>
    <input type="password" name="password" required>
    <div style="margin-top:8px"><button class="btn btn-primary" type="submit">Register</button> <a class="btn btn-outline" href="login.php">Back to login</a></div>
  </form>
</div>
</body>
</html>
