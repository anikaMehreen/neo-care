<?php
session_start();
require_once __DIR__.'/../../../configuration/child_growth_db.php';
require_once __DIR__.'/../../../includes/header.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='doctor'){
    header("Location: ../../auth/login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];
$child_id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM assigned_to WHERE doctor_id=:doctor_id AND child_id=:child_id");
$stmt->execute([':doctor_id'=>$doctor_id, ':child_id'=>$child_id]);
if(!$stmt->fetch()){
    die("Child not assigned to you.");
}

$stmt = $conn->prepare("SELECT * FROM child WHERE id=:child_id");
$stmt->execute([':child_id'=>$child_id]);
$child = $stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container mt-4">
    <h2>Child Dashboard: <?= htmlspecialchars($child['first_name'].' '.$child['last_name']) ?></h2>
    <div class="row mt-3 g-3">
        <div class="col-md-4">
            <a href="../../growth_records/list.php?child_id=<?= $child_id ?>" class="btn btn-primary w-100">Growth Records</a>
        </div>
        <div class="col-md-4">
            <a href="../../vaccination/list_records.php?child_id=<?= $child_id ?>" class="btn btn-success w-100">Vaccination Records</a>
        </div>
        <div class="col-md-4">
            <a href="../../toilet_log/list.php?child_id=<?= $child_id ?>" class="btn btn-warning w-100">Toilet Logs</a>
        </div>
        <div class="col-md-4">
            <a href="../../symptom_tracking/list_symptom.php?child_id=<?= $child_id ?>" class="btn btn-danger w-100">Symptom Tracking</a>
        </div>
        <div class="col-md-4">
            <a href="../../milestone/list.php?child_id=<?= $child_id ?>" class="btn btn-info w-100">Milestones</a>
        </div>
    </div>
    <a href="list_assigned_children.php" class="btn btn-secondary mt-3">Back</a>
</div>
