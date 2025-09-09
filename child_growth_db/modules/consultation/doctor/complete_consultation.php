<?php
session_start();
require_once __DIR__.'/../../../configuration/child_growth_db.php';
require_once __DIR__.'/../../../includes/header.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='doctor'){
    header("Location: ../../auth/login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];
$id = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM consultation WHERE id=:id AND doctor_id=:doctor_id AND status='approved'");
$stmt->execute([':id'=>$id, ':doctor_id'=>$doctor_id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$c){
    die("Consultation not found or cannot complete.");
}

$message = "";

if($_SERVER['REQUEST_METHOD']=='POST'){
    $summary = $_POST['summary'] ?? '';
    $stmt = $conn->prepare("UPDATE consultation SET summary=:summary, status='completed' WHERE id=:id");
    $stmt->execute([':summary'=>$summary, ':id'=>$id]);
    $message = "<div class='alert alert-success'>Consultation marked completed.</div>";
}
?>

<div class="container mt-4">
    <h2>Complete Consultation</h2>
    <?= $message; ?>
    <form method="POST" class="card p-3 shadow-sm">
        <div class="mb-3">
            <label for="summary" class="form-label">Summary</label>
            <textarea name="summary" id="summary" rows="5" class="form-control" required><?= htmlspecialchars($c['summary'] ?? '') ?></textarea>
        </div>
        <button class="btn btn-primary">Mark as Completed</button>
        <a href="list.php" class="btn btn-secondary">Back</a>
    </form>
</div>
