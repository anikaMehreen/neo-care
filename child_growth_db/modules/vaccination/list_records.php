<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

$children = [];
$selected_child = $_GET['child_id'] ?? null;

if ($role === 'parent') {
    $stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name 
                            FROM child 
                            WHERE parent_id = :pid 
                            ORDER BY first_name, last_name");
    $stmt->execute([':pid' => $user_id]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($selected_child) {
        $chk = $conn->prepare("SELECT id FROM child WHERE id=:cid AND parent_id=:pid");
        $chk->execute([':cid'=>$selected_child, ':pid'=>$user_id]);
        if (!$chk->fetch()) $selected_child = null;
    }
} elseif ($role === 'doctor') {
    require_once(__DIR__ . '/../consultation/doctor/doctor_authorization.php'); 
    $children = get_assigned_children($conn, $user_id);

    if ($selected_child && !get_assigned_children($conn, $user_id, $selected_child)) {
        $selected_child = null;
    }
} else {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'parent' && $selected_child && isset($_POST['records'])) {
    foreach ($_POST['records'] as $vid => $data) {
        $due_date = !empty($data['due_date']) ? $data['due_date'] : null;
        $completed_date = !empty($data['completed_date']) ? $data['completed_date'] : null;
        $status = !empty($data['status']) ? $data['status'] : null;

        $chk = $conn->prepare("SELECT id FROM vaccination_record WHERE child_id=:cid AND vaccination_id=:vid");
        $chk->execute([':cid'=>$selected_child, ':vid'=>$vid]);
        $exists = $chk->fetch();

        if ($exists) {
            $stmt = $conn->prepare("UPDATE vaccination_record 
                                    SET due_date=:due, completed_date=:completed, status=:status 
                                    WHERE id=:id");
            $stmt->execute([
                ':due'=>$due_date,
                ':completed'=>$completed_date,
                ':status'=>$status,
                ':id'=>$exists['id']
            ]);
        } else {
            $stmt = $conn->prepare("INSERT INTO vaccination_record (child_id, vaccination_id, due_date, completed_date, status) 
                                    VALUES (:cid, :vid, :due, :completed, :status)");
            $stmt->execute([
                ':cid'=>$selected_child,
                ':vid'=>$vid,
                ':due'=>$due_date,
                ':completed'=>$completed_date,
                ':status'=>$status
            ]);
        }
    }
    $success = "Vaccination records updated successfully.";
}

$records = [];
if ($selected_child) {
    $stmt = $conn->prepare("
        SELECT v.id as vaccine_id, v.name as vaccine_name, v.recommended_age,
               vr.due_date, vr.completed_date, vr.status
        FROM vaccination v
        LEFT JOIN vaccination_record vr
        ON vr.vaccination_id = v.id AND vr.child_id = :cid
        ORDER BY v.id
    ");
    $stmt->execute([':cid'=>$selected_child]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include '../../includes/header.php';
?>

<div class="container mt-4">
    <h2>Vaccination Records</h2>
    <a href="../dashboard/<?= $role ?>_dashboard.php" class="btn btn-secondary mb-3">← Back to Dashboard</a>

    <form method="GET" class="mb-3">
        <label for="child_id" class="form-label">Child</label>
        <select name="child_id" id="child_id" class="form-select w-auto d-inline-block" onchange="this.form.submit()">
            <option value="" <?= !$selected_child ? 'selected' : '' ?>>Select a child</option>
            <?php foreach ($children as $child): ?>
                <option value="<?= $child['id'] ?>" <?= ($selected_child == $child['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars(trim($child['first_name'].' '.($child['middle_name'] ?: '').' '.$child['last_name'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!$selected_child): ?>
        <div class="alert alert-info">Please select a child to view vaccination records.</div>
    <?php else: ?>
        <form method="POST">
            <table class="table table-bordered table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Vaccine</th>
                        <th>Recommended Age</th>
                        <th>Due Date</th>
                        <th>Status</th>
                        <th>Completed Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['vaccine_name']) ?></td>
                            <td><?= htmlspecialchars($row['recommended_age']) ?></td>
                            <td>
                                <?php if ($role === 'parent'): ?>
                                    <input type="date" name="records[<?= $row['vaccine_id'] ?>][due_date]" 
                                           value="<?= $row['due_date'] ?>" class="form-control">
                                <?php else: ?>
                                    <?= htmlspecialchars($row['due_date'] ?? '-') ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($role === 'parent'): ?>
                                    <select name="records[<?= $row['vaccine_id'] ?>][status]" class="form-select">
                                        <option value="" <?= $row['status'] === null ? 'selected' : '' ?>>Select</option>
                                        <option value="Pending" <?= $row['status'] === 'Pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="Completed" <?= $row['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                                    </select>
                                <?php else: ?>
                                    <?= htmlspecialchars($row['status'] ?? '-') ?>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($role === 'parent'): ?>
                                    <input type="date" name="records[<?= $row['vaccine_id'] ?>][completed_date]" 
                                           value="<?= $row['completed_date'] ?>" class="form-control">
                                <?php else: ?>
                                    <?= htmlspecialchars($row['completed_date'] ?? '-') ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($role === 'parent'): ?>
                <button type="submit" class="btn btn-primary">Save Records</button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
</div>
