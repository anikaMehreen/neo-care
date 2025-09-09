<?php
session_start();
require_once(__DIR__ . '/../../../configuration/child_growth_db.php');
require_once(__DIR__ . '/../../../includes/header.php');

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='doctor'){
    header("Location: ../../auth/login.php");
    exit;
}

$id = $_GET['id'] ?? 0;
$doctor_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT c.*, ch.first_name AS child_first, ch.last_name AS child_last,
           p.first_name AS parent_first, p.last_name AS parent_last
    FROM consultation c
    JOIN child ch ON c.child_id = ch.id
    JOIN web_user p ON ch.parent_id = p.id
    WHERE c.id=:id AND c.doctor_id=:doctor_id
");
$stmt->execute([':id'=>$id, ':doctor_id'=>$doctor_id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$c){
    die("Consultation not found or unauthorized.");
}
?>

<div class="container mt-4">
    <h2>Consultation Details</h2>
    <div class="card shadow-sm p-4">
        <p><strong>Child:</strong> <?= htmlspecialchars($c['child_first'].' '.$c['child_last']) ?></p>
        <p><strong>Parent:</strong> <?= htmlspecialchars($c['parent_first'].' '.$c['parent_last']) ?></p>
        <p><strong>Date & Time:</strong> <?= date("M d, Y H:i", strtotime($c['consultation_date'])) ?></p>
        <p><strong>Reason:</strong> <?= nl2br(htmlspecialchars($c['reason'])) ?></p>
        <p><strong>Status:</strong> <?= ucfirst($c['status']) ?></p>
        <?php if($c['status']=='completed'): ?>
            <p><strong>Summary:</strong> <?= nl2br(htmlspecialchars($c['summary'])) ?></p>
        <?php endif; ?>
        <a href="list.php" class="btn btn-secondary">Back</a>
    </div>
</div>
