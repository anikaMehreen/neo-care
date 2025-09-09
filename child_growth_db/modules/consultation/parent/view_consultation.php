<?php
session_start();
require_once(__DIR__ . '/../../../configuration/child_growth_db.php');
require_once(__DIR__ . '/../../../includes/header.php');

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='parent'){
    header("Location: ../../auth/login.php");
    exit;
}

$id = $_GET['id'] ?? 0;
$parent_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT c.*, ch.first_name AS child_first, ch.last_name AS child_last,
           d.first_name AS doctor_first, d.last_name AS doctor_last
    FROM consultation c
    JOIN child ch ON c.child_id = ch.id
    LEFT JOIN web_user d ON c.doctor_id = d.id
    WHERE c.id=:id AND ch.parent_id=:parent_id
");
$stmt->execute([':id'=>$id, ':parent_id'=>$parent_id]);
$c = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$c){
    die("Consultation not found.");
}
?>

<div class="container mt-4">
    <h2 class="mb-4">Consultation Details</h2>

    <div class="card shadow-sm p-4">
        <p><strong>Child:</strong> <?= htmlspecialchars($c['child_first'].' '.$c['child_last']) ?></p>
        <p><strong>Doctor:</strong> <?= $c['doctor_first'] ? htmlspecialchars($c['doctor_first'].' '.$c['doctor_last']) : 'Not Assigned' ?></p>
        <p><strong>Date & Time:</strong> <?= date("M d, Y H:i", strtotime($c['consultation_date'])) ?></p>
        <p><strong>Reason:</strong> <?= nl2br(htmlspecialchars($c['reason'])) ?></p>
        <p><strong>Status:</strong> <?= ucfirst($c['status']) ?></p>
        <?php if($c['status']=='completed'): ?>
            <p><strong>Summary:</strong> <?= nl2br(htmlspecialchars($c['summary'])) ?></p>
        <?php endif; ?>
        <a href="list.php" class="btn btn-secondary">Back</a>
    </div>
</div>
