<?php
session_start();
require_once(__DIR__ . '/../../../configuration/child_growth_db.php');
require_once(__DIR__ . '/../../../includes/header.php');

if(!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor'){
    header("Location: ../../auth/login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all';
$where = '';
$params = [':doctor_id'=>$doctor_id];

if ($filter === 'pending') $where = "AND c.status='pending'";
elseif ($filter === 'approved') $where = "AND c.status='approved'";
elseif ($filter === 'completed') $where = "AND c.status='completed'";

$stmt = $conn->prepare("
    SELECT c.*, ch.first_name AS child_first, ch.last_name AS child_last,
           p.first_name AS parent_first, p.last_name AS parent_last
    FROM consultation c
    JOIN child ch ON c.child_id = ch.id
    JOIN web_user p ON ch.parent_id = p.id
    WHERE c.doctor_id=:doctor_id $where
    ORDER BY c.consultation_date DESC
");
$stmt->execute($params);
$consultations = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container mt-4">
    <h2>Consultations</h2>
        <a href="../../dashboard/doctor_dashboard.php" class="btn btn-secondary mb-3"> ← Back to Dashboard</a>

    <div class="mb-3">
        <a href="list.php?filter=all" class="btn btn-outline-secondary btn-sm">All</a>
        <a href="list.php?filter=pending" class="btn btn-outline-warning btn-sm">Pending</a>
        <a href="list.php?filter=approved" class="btn btn-outline-primary btn-sm">Approved</a>
        <a href="list.php?filter=completed" class="btn btn-outline-success btn-sm">Completed</a>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <?php if(count($consultations)===0): ?>
                <p class="text-muted">No consultations found.</p>
            <?php else: ?>
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Parent</th>
                            <th>Date & Time</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($consultations as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['child_first'].' '.$c['child_last']) ?></td>
                            <td><?= htmlspecialchars($c['parent_first'].' '.$c['parent_last']) ?></td>
                            <td><?= date("M d, Y H:i", strtotime($c['consultation_date'])) ?></td>
                            <td><?= ucfirst($c['status']) ?></td>
                            <td>
                                <a href="view_consultation.php?id=<?= $c['id'] ?>" class="btn btn-info btn-sm">View</a>
                                <?php if($c['status']=='pending'): ?>
                                    <a href="approve_consultation.php?id=<?= $c['id'] ?>" class="btn btn-success btn-sm">Approve</a>
                                    <a href="reject_consultation.php?id=<?= $c['id'] ?>" class="btn btn-danger btn-sm">Reject</a>
                                <?php elseif($c['status']=='approved'): ?>
                                    <a href="complete_consultation.php?id=<?= $c['id'] ?>" class="btn btn-primary btn-sm">Complete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
