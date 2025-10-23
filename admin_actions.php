<?php
require_once 'config.php';
if(!is_logged_in()) header("Location: login.php");
$user = current_user($mysqli);
if($user['role'] !== 'Admin'){ header("Location: dashboard.php"); exit; }

if(isset($_GET['grant']) && is_numeric($_GET['grant'])){
    $tid = intval($_GET['grant']);
    $stmt = $mysqli->prepare("UPDATE users SET certified = 1 WHERE id = ?");
    $stmt->bind_param("i",$tid); $stmt->execute(); $stmt->close();
    $stmt2 = $mysqli->prepare("UPDATE cert_requests SET status='granted' WHERE tutor_id = ?");
    $stmt2->bind_param("i",$tid); $stmt2->execute(); $stmt2->close();
    header("Location: admin_actions.php");
    exit;
}
$users = $mysqli->query("SELECT id,user_id,full_name,school_email,role,certified FROM users ORDER BY created_at DESC");
$certs = $mysqli->query("SELECT cr.*, u.full_name FROM cert_requests cr JOIN users u ON cr.tutor_id = u.id WHERE cr.status='pending' ORDER BY cr.created_at DESC");
?>
<!doctype html>
<html><head><meta charset="utf-8"><title>Admin Panel</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="header"><div class="logo">FR</div><div><div class="title">Admin Panel</div><div class="lead">Manage users & certifications</div></div><div style="margin-left:auto"><a class="btn btn-outline" href="dashboard.php">Back</a></div></div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
    <div class="card"><h4>Registered Users</h4><?php while($u=$users->fetch_assoc()){ echo "<div class='note'><strong>".htmlspecialchars($u['full_name'])."</strong> (".$u['role'].")<br>".htmlspecialchars($u['school_email'])." ".($u['certified']?'<span style="color:gold">● Certified</span>':'')."</div>"; } ?></div>

    <div class="card"><h4>Pending Certification Requests</h4><?php if($certs->num_rows===0) echo "<div class='note'>None</div>"; while($c=$certs->fetch_assoc()){ echo "<div class='note'><strong>".htmlspecialchars($c['full_name'])."</strong> — ".intval($c['hours'])." hrs<br><a class='btn btn-primary' href='?grant=".intval($c['tutor_id'])."'>Grant Certification</a></div>"; } ?></div>
  </div>

  <div style="margin-top:12px"><a class="btn btn-outline" href="logout.php">Log out</a></div>
</div>
</body></html>
