<?php
session_start();
require_once __DIR__.'/../../../configuration/child_growth_db.php';
require_once __DIR__.'/../../../includes/header.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role']!=='doctor'){
    header("Location: ../../auth/login.php");
    exit;
}

$doctor_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT ch.*, p.first_name AS parent_first, p.last_name AS parent_last
    FROM assigned_to a
    JOIN child ch ON a.child_id = ch.id
    JOIN web_user p ON ch.parent_id = p.id
    WHERE a.doctor_id=:doctor_id
    ORDER BY ch.first_name
");
$stmt->execute([':doctor_id'=>$doctor_id]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container mt-4">
    <h2>Assigned Children</h2>
    <a href="../../dashboard/doctor_dashboard.php" class="btn btn-secondary mb-3"> ← Back to Dashboard</a>
    <div class="card shadow-sm">
        <div class="card-body">
        <?php if(count($children)==0): ?>
            <p>No children assigned yet.</p>
        <?php else: ?>
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>Child</th>
                        <th>Parent</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach($children as $ch): ?>
                    <tr>
                        <td><?= htmlspecialchars($ch['first_name'].' '.$ch['last_name']) ?></td>
                        <td><?= htmlspecialchars($ch['parent_first'].' '.$ch['parent_last']) ?></td>
                        <td>
                            <a href="view_assigned_children.php?id=<?= $ch['id'] ?>" class="btn btn-info btn-sm">View Dashboard</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        </div>
    </div>
</div>
