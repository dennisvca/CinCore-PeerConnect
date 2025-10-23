<?php
require_once 'config.php';
?>
<!doctype html>
<html>
<head>
  <meta charset="utf-8"><title>PeerConnect — Home</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <div class="container">
    <div class="header">
      <div class="logo">FR</div>
      <div>
        <div class="title">PeerConnect — FEU Roosevelt</div>
        <div class="lead">Peer tutoring • Notes • Scheduling • Feedback</div>
      </div>
    </div>

    <div class="center-hero">
      <div class="h1">Welcome</div>
      <p>to the FEU Roosevelt Tutoring System</p>
      <div style="margin-top:12px">
        <button class="btn btn-primary" onclick="location.href='login.php'">Get Started</button>
        <button class="btn btn-outline" onclick="location.href='register.php'">Create Account</button>
      </div>
    </div>

    <div class="footer">© FEU Roosevelt — PeerConnect (prototype)</div>
  </div>
</body>
</html>
