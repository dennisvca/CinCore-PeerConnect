<?php
require_once 'config.php';
if(!is_logged_in()){ header("Location: login.php"); exit; }
$user = current_user($mysqli);
$view = $_GET['view'] ?? 'overview';
$message = '';

// helper function
function find_user_by_email($mysqli, $email){
    $stmt = $mysqli->prepare("SELECT id,full_name,school_email,role,certified FROM users WHERE school_email=?");
    $stmt->bind_param("s",$email);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res->fetch_assoc();
    $stmt->close();
    return $row;
}

// handle POST actions
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    if(isset($_POST['action']) && $_POST['action'] == 'upload_note'){
        $title = trim($_POST['title'] ?? '');
        $topic_id = intval($_POST['topic_id'] ?? 0);
        $filePath = null;
        if(!empty($_FILES['file']['name'])){
            $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
            $allowed = ['pdf','docx','jpg','jpeg','png'];
            if(!in_array($ext,$allowed)){ $message = 'Invalid file type'; }
            else {
                $targetDir = __DIR__.'/uploads';
                if(!is_dir($targetDir)) mkdir($targetDir,0775,true);
                $fname = time().'_'.bin2hex(random_bytes(4)).'.'.$ext;
                $dest = $targetDir.'/'.$fname;
                if(move_uploaded_file($_FILES['file']['tmp_name'],$dest)){
                    $filePath = 'uploads/'.$fname;
                } else $message = 'Failed to save file';
            }
        }
        if(empty($message)){
            $stmt = $mysqli->prepare("INSERT INTO uploads (topic_id, uploaded_by, file_name, file_url) VALUES (?,?,?,?)");
            $fileNameOnly = $_FILES['file']['name'] ?? ($title ?: 'attachment');
            $stmt->bind_param("iiss", $topic_id, $user['id'], $fileNameOnly, $filePath);
            $stmt->execute(); $stmt->close();
            $message = 'Note uploaded';
            $view = 'notes';
        }
    }

    if(isset($_POST['action']) && $_POST['action']=='create_request'){
        $tutor_email = strtolower(trim($_POST['tutor_email'] ?? ''));
        $topic = trim($_POST['topic'] ?? '');
        $tutor = find_user_by_email($mysqli,$tutor_email);
        if(!$tutor || $tutor['role']!=='StudentTutor') $message='Tutor not found';
        else {
            $stmt = $mysqli->prepare("INSERT INTO requests (requested_by,tutor_id,topic,reason) VALUES (?,?,?,?)");
            $stmt->bind_param("iiss", $user['id'], $tutor['id'], $topic, $_POST['reason']);
            $stmt->execute(); $stmt->close();
            $message='Request sent';
            $view='requests';
        }
    }

    if(isset($_POST['action']) && $_POST['action']=='send_msg'){
        $to_email = strtolower(trim($_POST['to_email'] ?? ''));
        $text = trim($_POST['message'] ?? '');
        $other = find_user_by_email($mysqli,$to_email);
        if($other){
            $stmt = $mysqli->prepare("INSERT INTO messages (sender_id,receiver_id,message) VALUES (?,?,?)");
            $stmt->bind_param("iis",$user['id'],$other['id'],$text);
            $stmt->execute(); $stmt->close();
            $message='Message sent';
            $view='chat';
        } else $message='User not found';
    }

    if(isset($_POST['action']) && $_POST['action']=='send_feedback'){
        $tutor_email = strtolower(trim($_POST['tutor_email'] ?? ''));
        $rating = intval($_POST['rating'] ?? 5);
        $comments = trim($_POST['comments'] ?? '');
        $tutor = find_user_by_email($mysqli,$tutor_email);
        if($tutor && $tutor['role']=='StudentTutor'){
            $stmt = $mysqli->prepare("INSERT INTO feedbacks (given_by,given_to,rating,comment) VALUES (?,?,?,?)");
            $stmt->bind_param("iiis",$user['id'],$tutor['id'],$rating,$comments);
            $stmt->execute(); $stmt->close();
            $message='Feedback submitted';
            $view='feedback';
        } else $message='Tutor not found';
    }

    if(isset($_POST['action']) && $_POST['action']=='req_cert'){
        $hours = intval($_POST['hours'] ?? 0);
        if($hours <= 0) $message='Enter hours';
        else {
            $stmt = $mysqli->prepare("INSERT INTO cert_requests (tutor_id,hours) VALUES (?,?)");
            $stmt->bind_param("ii",$user['id'],$hours);
            $stmt->execute(); $stmt->close();
            $message='Certification request sent';
            $view='cert';
        }
    }

    if(isset($_POST['action']) && $_POST['action']=='accept_request' && $user['role']=='StudentTutor'){
        $req_id = intval($_POST['req_id']);
        $stmt = $mysqli->prepare("UPDATE requests SET status='accepted' WHERE id=? AND tutor_id=?");
        $stmt->bind_param("ii",$req_id,$user['id']); $stmt->execute(); $stmt->close();
        $message='Request accepted';
    }
}
?>
<!doctype html>
<html>
<head><meta charset="utf-8"><title>Dashboard</title><link rel="stylesheet" href="style.css"></head>
<body>
<div class="container">
  <div class="header">
    <div class="logo">FR</div>
    <div><div class="title">Dashboard</div><div class="lead"><?=htmlspecialchars($user['full_name'])?> — <?=htmlspecialchars($user['role'])?></div></div>
    <div style="margin-left:auto"><a class="btn btn-outline" href="logout.php">Log out</a></div>
  </div>

  <div class="dash">
    <div class="sidebar">
      <div style="font-weight:700;margin-bottom:8px">Menu</div>
      <div><a href="dashboard.php?view=overview" style="color:#fff;text-decoration:none;">🏠 Overview</a></div>
      <div><a href="dashboard.php?view=requests" style="color:#fff;text-decoration:none;">📩 Requests</a></div>
      <div><a href="dashboard.php?view=schedule" style="color:#fff;text-decoration:none;">📅 Schedule</a></div>
      <div><a href="dashboard.php?view=chat" style="color:#fff;text-decoration:none;">💬 Chat</a></div>
      <div><a href="dashboard.php?view=subjects" style="color:#fff;text-decoration:none;">📚 Subjects</a></div>
      <div><a href="dashboard.php?view=notes" style="color:#fff;text-decoration:none;">📎 Notes / Upload</a></div>
      <div><a href="dashboard.php?view=feedback" style="color:#fff;text-decoration:none;">📝 Feedback</a></div>
      <div><a href="dashboard.php?view=cert" style="color:#fff;text-decoration:none;">🎖 Certification</a></div>
      <?php if($user['role']=='Admin'): ?><div style="margin-top:8px;"><a href="admin_actions.php" style="color:#fff;text-decoration:none;">⚙️ Admin Panel</a></div><?php endif; ?>
    </div>

    <div class="content">
      <?php if($message) echo '<div class="card">'.$message.'</div>'; ?>

      <?php if($view=='overview'): ?>
        <h3>Overview</h3>
        <div class="card"><strong>Role:</strong> <?=htmlspecialchars($user['role'])?> <?=($user['certified']?'<span style="color:gold">● Certified</span>':'')?><br><strong>Email:</strong> <?=htmlspecialchars($user['school_email'])?></div>

      <?php elseif($view=='requests'): ?>
        <h3>Requests</h3>
        <?php if($user['role']=='Student'): ?>
          <form method="post" class="form">
            <input type="hidden" name="action" value="create_request">
            <label>Tutor Email</label><input type="email" name="tutor_email" required>
            <label>Topic</label><input type="text" name="topic" required>
            <label>Reason</label><textarea name="reason"></textarea>
            <div style="margin-top:8px"><button class="btn btn-primary" type="submit">Send Request</button></div>
          </form>
        <?php endif; ?>

        <div style="margin-top:12px">
        <?php
          $stmt = $mysqli->prepare("SELECT r.*, u1.full_name AS requester_name, u2.full_name AS tutor_name FROM requests r JOIN users u1 ON r.requested_by=u1.id JOIN users u2 ON r.tutor_id=u2.id WHERE r.requested_by=? OR r.tutor_id=? ORDER BY r.created_at DESC");
          $stmt->bind_param("ii",$user['id'],$user['id']); $stmt->execute(); $res = $stmt->get_result();
          while($r = $res->fetch_assoc()){
            echo "<div class='note'><strong>".htmlspecialchars($r['topic'])."</strong><div>From: {$r['requester_name']} → To: {$r['tutor_name']} — {$r['status']}</div>";
            if($user['role']=='StudentTutor' && $r['tutor_id']==$user['id'] && $r['status']=='pending'){
              echo "<form method='post' style='margin-top:6px'><input type='hidden' name='action' value='accept_request'><input type='hidden' name='req_id' value='".intval($r['id'])."'><button class='btn btn-primary' type='submit'>Accept</button></form>";
            }
            echo "</div>";
          }
          $stmt->close();
        ?>
        </div>

      <?php elseif($view=='schedule'): ?>
        <h3>Schedule / Sessions</h3>
        <div class="card">
          <?php
            $stmt = $mysqli->prepare("SELECT s.*, t.subject_name, u1.full_name AS tutor_name, u2.full_name AS student_name FROM schedules s LEFT JOIN subjects t ON s.subject_id=t.id JOIN users u1 ON s.tutor_id=u1.id JOIN users u2 ON s.student_id=u2.id WHERE s.tutor_id=? OR s.student_id=? ORDER BY s.created_at DESC");
            $stmt->bind_param("ii",$user['id'],$user['id']); $stmt->execute(); $res = $stmt->get_result();
            while($s = $res->fetch_assoc()){
              echo "<div class='note'><strong>".htmlspecialchars($s['subject_name'])."</strong><div>{$s['student_name']} ↔ {$s['tutor_name']} — {$s['scheduled_date']} {$s['scheduled_time']} — {$s['status']}</div></div>";
            }
            $stmt->close();
          ?>
        </div>

      <?php elseif($view=='chat'): ?>
        <h3>Chat</h3>
        <form method="post" class="form">
          <input type="hidden" name="action" value="send_msg">
          <label>Send to (email)</label><input type="email" name="to_email" required>
          <label>Message</label><textarea name="message" rows="3"></textarea>
          <div style="margin-top:8px"><button class="btn btn-primary" type="submit">Send</button></div>
        </form>
        <div style="margin-top:12px">
          <h4>Recent messages</h4>
          <?php
            $stmt = $mysqli->prepare("SELECT m.*, su.full_name AS sender_name, ru.full_name AS receiver_name FROM messages m JOIN users su ON m.sender_id=su.id JOIN users ru ON m.receiver_id=ru.id WHERE m.sender_id=? OR m.receiver_id=? ORDER BY m.created_at DESC LIMIT 50");
            $stmt->bind_param("ii",$user['id'],$user['id']); $stmt->execute(); $res = $stmt->get_result();
            while($m = $res->fetch_assoc()){
              echo "<div class='note'><strong>{$m['sender_name']}</strong> to <em>{$m['receiver_name']}</em>: ".htmlspecialchars($m['message'])."<div style='font-size:12px;color:#ddd'>{$m['created_at']}</div></div>";
            }
            $stmt->close();
          ?>
        </div>

      <?php elseif($view=='subjects'): ?>
        <h3>Subjects & Topics</h3>
        <?php
          $stmt = $mysqli->prepare("SELECT * FROM subjects ORDER BY id DESC");
          $stmt->execute(); $res = $stmt->get_result();
          while($s = $res->fetch_assoc()){
            echo "<div class='card'><strong>".htmlspecialchars($s['subject_name'])."</strong><div>".nl2br(htmlspecialchars($s['description']))."</div></div>";
          } $stmt->close();
        ?>

      <?php elseif($view=='notes'): ?>
        <h3>Notes & Uploads</h3>
        <form method="post" enctype="multipart/form-data" class="form">
          <input type="hidden" name="action" value="upload_note">
          <label>Topic (optional)</label>
          <select name="topic_id"><option value="0">-- none --</option>
            <?php
              $qq = $mysqli->query("SELECT id,title FROM topics ORDER BY created_at DESC");
              while($t = $qq->fetch_assoc()){
                echo "<option value='{$t['id']}'>".htmlspecialchars($t['title'])."</option>";
              }
            ?>
          </select>
          <label>File</label><input type="file" name="file">
          <div style="margin-top:8px"><button class="btn btn-primary" type="submit">Upload Note</button></div>
        </form>

        <div style="margin-top:12px">
          <?php
            $stmt = $mysqli->prepare("SELECT u.*, usr.full_name FROM uploads u JOIN users usr ON u.uploaded_by = usr.id ORDER BY u.created_at DESC");
            $stmt->execute(); $res = $stmt->get_result();
            while($up = $res->fetch_assoc()){
              echo "<div class='note'><strong>".htmlspecialchars($up['file_name'])."</strong> — by {$up['full_name']} <div><a href='".htmlspecialchars($up['file_url'])."' download>Download</a> | Uploaded: {$up['created_at']}</div></div>";
            } $stmt->close();
          ?>
        </div>

      <?php elseif($view=='feedback'): ?>
        <h3>Feedback</h3>
        <?php if($user['role']=='Student'): ?>
          <form method="post" class="form"><input type="hidden" name="action" value="send_feedback"><label>Tutor Email</label><input type="email" name="tutor_email" required><label>Rating</label><input type="number" name="rating" min="1" max="5" value="5"><label>Comments</label><textarea name="comments"></textarea><div style="margin-top:8px"><button class="btn btn-primary" type="submit">Send Feedback</button></div></form>
        <?php endif; ?>

        <div style="margin-top:12px">
          <?php
            $stmt = $mysqli->prepare("SELECT f.*, s.full_name AS student_name, t.full_name AS tutor_name FROM feedbacks f JOIN users s ON f.given_by = s.id JOIN users t ON f.given_to = t.id ORDER BY f.created_at DESC");
            $stmt->execute(); $res = $stmt->get_result();
            while($f = $res->fetch_assoc()){
              echo "<div class='note'><strong>".htmlspecialchars($f['tutor_name'])."</strong> — {$f['rating']}/5 <div>by {$f['student_name']}</div><div>".nl2br(htmlspecialchars($f['comment']))."</div></div>";
            } $stmt->close();
          ?>
        </div>

      <?php elseif($view=='cert'): ?>
        <h3>Certification</h3>
        <?php if($user['role']=='StudentTutor'): ?>
          <div class="card">Your certified status: <?=($user['certified']?'<strong style="color:gold">Certified</strong>':'<em>Not certified</em>')?></div>
          <form method="post" class="form"><input type="hidden" name="action" value="req_cert"><label>Hours completed</label><input type="number" name="hours" min="1" required><div style="margin-top:8px"><button class="btn btn-primary" type="submit">Request Certification</button></div></form>
        <?php else: ?>
          <div class="card">Certification is for Student Tutors. Admin will review requests.</div>
        <?php endif; ?>

        <div style="margin-top:12px">
          <?php
            $stmt = $mysqli->prepare("SELECT cr.*, u.full_name FROM cert_requests cr JOIN users u ON cr.tutor_id = u.id ORDER BY cr.created_at DESC");
            $stmt->execute(); $res = $stmt->get_result();
            if($res->num_rows === 0) echo "<div class='note'>No requests</div>";
            while($c = $res->fetch_assoc()){
              echo "<div class='note'><strong>{$c['full_name']}</strong> — {$c['hours']} hrs — {$c['status']}</div>";
            }
            $stmt->close();
          ?>
        </div>

      <?php else: ?>
        <h3>Overview</h3>
      <?php endif; ?>

    </div>
  </div>

  <div class="footer">© FEU Roosevelt Tutoring System</div>
</div>
</body>
</html>
