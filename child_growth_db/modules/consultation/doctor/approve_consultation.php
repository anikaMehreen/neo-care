<?php
session_start();
require_once __DIR__.'/../../../configuration/child_growth_db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='doctor'){
    header("Location: ../../auth/login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];
$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM consultation WHERE id=:id AND doctor_id=:doctor_id AND status='pending'");
$stmt->execute([':id'=>$id, ':doctor_id'=>$doctor_id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$c){
    die("Consultation not found or cannot approve.");
}

$conn->prepare("UPDATE consultation SET status='approved' WHERE id=:id")->execute([':id'=>$id]);

$stmt2 = $conn->prepare("INSERT IGNORE INTO assigned_to (doctor_id, child_id) VALUES (:doctor_id, :child_id)");
$stmt2->execute([':doctor_id'=>$doctor_id, ':child_id'=>$c['child_id']]);

header("Location: list.php");
exit;
