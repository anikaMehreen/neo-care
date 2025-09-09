<?php
session_start();
require_once '../../../configuration/child_growth_db.php';
require_once '../../../includes/header.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='parent'){
    header("Location: ../../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT c.*, ch.first_name AS child_first, ch.last_name AS child_last,
           d.first_name AS doctor_first, d.last_name AS doctor_last
    FROM consultation c
    JOIN child ch ON c.child_id = ch.id
    LEFT JOIN web_user d ON c.doctor_id = d.id
    WHERE ch.parent_id = :parent_id
    ORDER BY c.consultation_date DESC
");
$stmt->execute([':parent_id'=>$parent_id]);
$consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container mt-4">
    <h2 class="mb-4">Your Consultations</h2>
    <a href="../../dashboard/parent_dashboard.php" class="btn btn-secondary mb-3"> ← Back to Dashboard</a>
    <a href="request_consultation.php" class="btn btn-primary mb-3">Request Consultation</a>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if(count($consultations) > 0): ?>
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Child</th>
                        <th>Doctor</th>
                        <th>Date & Time</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($consultations as $c): ?>
                    <tr>
                        <td><?= htmlspecialchars($c['child_first'].' '.$c['child_last']) ?></td>
                        <td><?= $c['doctor_first'] ? htmlspecialchars($c['doctor_first'].' '.$c['doctor_last']) : 'Not Assigned' ?></td>
                        <td><?= date("M d, Y H:i", strtotime($c['consultation_date'])) ?></td>
                        <td><?= ucfirst($c['status']) ?></td>
                        <td>
                            <a href="view_consultation.php?id=<?= $c['id'] ?>" class="btn btn-info btn-sm">View</a>
                            <?php if($c['status']=='pending'): ?>
                                <a href="cancel_consultation.php?id=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure?')">Cancel</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
                <p class="text-muted">No consultations found.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
