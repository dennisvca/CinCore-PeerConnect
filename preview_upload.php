<?php
require_once 'config.php';
if(!is_logged_in()) header("Location: login.php");
$stmt = $mysqli->prepare("SELECT u.*, usr.full_name FROM uploads u JOIN users usr ON u.uploaded_by = usr.id ORDER BY u.created_at DESC");
$stmt->execute(); $res = $stmt->get_result();
?>
<!doctype html><html><head><meta charset="utf-8"><title>Uploads</title><link rel="stylesheet" href="style.css"></head><body>
<div class="container">
  <div class="header"><div class="logo">FR</div><div><div class="title">Uploaded Files</div><div class="lead">Shared notes & attachments</div></div><div style="margin-left:auto"><a class="btn btn-outline" href="dashboard.php">Back</a></div></div>
  <?php while($r=$res->fetch_assoc()){ echo "<div class='note'><strong>".htmlspecialchars($r['file_name'])."</strong><div>by ".htmlspecialchars($r['full_name'])." — ".$r['created_at']."</div><div style='margin-top:6px'><a class='btn btn-primary' href='".htmlspecialchars($r['file_url'])."' download>Download</a></div></div>"; } ?>
</div>
</body></html>
