<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $record_id = $_POST['record_id'];
    $status = $_POST['status'];
    $due_date = $_POST['due_date'];

    $stmt = $conn->prepare("UPDATE vaccination_record SET status=:status, due_date=:due WHERE id=:rid");
    $stmt->execute([
        ':status'=>$status,
        ':due'=>$due_date,
        ':rid'=>$record_id
    ]);

    header("Location: list_records.php?child_id=" . $_POST['child_id']);
    exit;
}
?>


