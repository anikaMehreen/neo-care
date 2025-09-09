<?php
session_start();
require_once __DIR__.'/../../../configuration/child_growth_db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='doctor'){
    header("Location: ../../auth/login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];
$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("UPDATE consultation SET status='cancelled' WHERE id=:id AND doctor_id=:doctor_id AND status='pending'");
$stmt->execute([':id'=>$id, ':doctor_id'=>$doctor_id]);

header("Location: list.php");
exit;
