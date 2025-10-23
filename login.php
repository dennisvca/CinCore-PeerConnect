<?php
require_once 'config.php';
$err = '';
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass = $_POST['password'] ?? '';
    if(!$email || !$pass) $err = 'Please enter email and password.';
    else {
        $stmt = $mysqli->prepare("SELECT id, password, role FROM users WHERE school_email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        if($row = $res->fetch_assoc()){
            if(password_verify($pass, $row['password'])){
                $_SESSION['user_id'] = $row['id'];
                header("Location: dashboard.php");
                exit;
            } else $err = 'Invalid credentials';
        } else $err = 'Account not found';
        $stmt->close();
    }
}
$registered = isset($_GET['registered']);
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Login</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="header"><div class="logo">FR</div><div><div class="title">Log in</div><div class="lead">Use your school email</div></div></div>

  <?php if($registered): ?><div class="card" style="background:rgba(0,128,0,0.12)">Account created — please login</div><?php endif; ?>
  <?php if($err): ?><div class="card" style="background:rgba(255,0,0,0.12)"><?=$err?></div><?php endif; ?>

  <form method="post" class="form">
    <label>School Email</label>
    <input type="email" name="email" required>
    <label>Password</label>
    <input type="password" name="password" required>
    <div style="margin-top:8px"><button class="btn btn-primary" type="submit">Log in</button> <a class="btn btn-outline" href="register.php">Create account</a></div>
  </form>
</div>
</body>
</html>
