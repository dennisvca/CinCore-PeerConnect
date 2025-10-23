<?php
session_start();

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'peerconnect_db';

$mysqli = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($mysqli->connect_errno) {
    die("DB connection failed: " . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');

function is_logged_in(){
    return isset($_SESSION['user_id']);
}

function current_user($mysqli){
    if(!is_logged_in()) return null;
    $id = intval($_SESSION['user_id']);
    $stmt = $mysqli->prepare("SELECT id, user_id, full_name, school_email, role, certified FROM users WHERE id = ?");
    $stmt->bind_param("i",$id);
    $stmt->execute();
    $res = $stmt->get_result();
    $u = $res->fetch_assoc();
    $stmt->close();
    return $u;
}
