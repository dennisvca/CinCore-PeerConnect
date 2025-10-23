<?php
require_once 'config.php';
if(!is_logged_in()){ header("Location: login.php"); exit; }
$user = current_user($mysqli);
$message = '';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!empty($_FILES['file']['name'])){
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf','docx','jpg','jpeg','png'];
        if(!in_array($ext,$allowed)) $message = 'Invalid file type';
        else {
            $target = __DIR__.'/uploads';
            if(!is_dir($target)) mkdir($target,0775,true);
            $fname = time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
            $dest = $target.'/'.$fname;
            if(move_uploaded_file($_FILES['file']['tmp_name'],$dest)){
                $file_url = 'uploads/'.$fname;
                $stmt = $mysqli->prepare("INSERT INTO uploads (uploaded_by,file_name,file_url) VALUES (?,?,?)");
                $fn = $_FILES['file']['name'];
                $stmt->bind_param("iss",$user['id'],$fn,$file_url);
                $stmt->execute(); $stmt->close();
                $message = 'Upload successful';
            } else $message = 'Upload failed';
        }
    } else $message = 'Choose a file';
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Upload</title><link rel="stylesheet" href="style.css"></head><body>
<div class="container">
  <div class="header"><div class="logo">FR</div><div><div class="title">Upload Notes</div><div class="lead">Upload a file to share</div></div></div>
  <?php if($message) echo '<div class="card">'.$message.'</div>'; ?>
  <form method="post" enctype="multipart/form-data" class="form">
    <label>File</label><input type="file" name="file" required>
    <div style="margin-top:8px"><button class="btn btn-primary" type="submit">Upload</button></div>
  </form>
  <div style="margin-top:12px"><a class="btn btn-outline" href="dashboard.php">Back</a></div>
</div>
</body></html>
