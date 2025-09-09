<?php
session_start();
require_once '../../../configuration/child_growth_db.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='parent'){
    header("Location: ../../auth/login.php");
    exit;
}

$id = $_GET['id'] ?? 0;
$parent_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    DELETE c FROM consultation c
    JOIN child ch ON c.child_id = ch.id
    WHERE c.id=:id AND c.status='pending' AND ch.parent_id=:parent_id
");
$stmt->execute([':id'=>$id, ':parent_id'=>$parent_id]);

header("Location: list.php");
exit;
