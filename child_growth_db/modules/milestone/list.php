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
$records = [];
$selected_child = $_GET['child_id'] ?? null;
$filter_age = $_GET['age_group'] ?? null;
$success = '';

if ($role === 'parent') {
    $stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name FROM child WHERE parent_id = :pid ORDER BY first_name, last_name");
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

    if ($selected_child) {
        $assigned_ids = array_column($children, 'id');
        if (!in_array($selected_child, $assigned_ids)) $selected_child = null;
    }
} else {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['records']) && $role === 'parent' && $selected_child) {
    foreach ($_POST['records'] as $mid => $data) {
        $achieved = !empty($data['achieved']) ? 1 : 0;
        $notes = !empty($data['notes']) ? $data['notes'] : null;

        $chk = $conn->prepare("SELECT id FROM milestone_record WHERE child_id=:cid AND milestone_id=:mid");
        $chk->execute([':cid'=>$selected_child, ':mid'=>$mid]);
        $exists = $chk->fetch();

        if ($exists) {
            $stmt = $conn->prepare("UPDATE milestone_record SET achieved=:achieved, notes=:notes WHERE id=:id");
            $stmt->execute([':achieved'=>$achieved, ':notes'=>$notes, ':id'=>$exists['id']]);
        } else {
            $stmt = $conn->prepare("INSERT INTO milestone_record (child_id, milestone_id, achieved, notes) VALUES (:cid, :mid, :achieved, :notes)");
            $stmt->execute([':cid'=>$selected_child, ':mid'=>$mid, ':achieved'=>$achieved, ':notes'=>$notes]);
        }
    }
    $success = "Milestone records updated successfully.";
}

$age_groups = [];
if ($selected_child) {
    $stmt = $conn->prepare("SELECT DISTINCT age_group FROM milestone ORDER BY id");
    $stmt->execute();
    $age_groups = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $query = "
        SELECT m.id as milestone_id, m.age_group, m.milestone_category, m.description,
               mr.achieved, mr.notes
        FROM milestone m
        LEFT JOIN milestone_record mr
        ON mr.milestone_id = m.id AND mr.child_id = :cid
    ";
    $params = [':cid'=>$selected_child];

    if ($filter_age) {
        $query .= " WHERE m.age_group=:age_group ";
        $params[':age_group'] = $filter_age;
    }

    $query .= " ORDER BY m.id";
    $stmt = $conn->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include '../../includes/header.php';
?>

<div class="container mt-4">
    <h2>Milestone Records</h2>
    <a href="../dashboard/<?= $role ?>_dashboard.php" class="btn btn-secondary mb-3">← Back to Dashboard</a>

    <form method="GET" class="mb-3">
        <label for="child_id" class="form-label">Child <span class="text-danger">*</span></label>
        <select name="child_id" id="child_id" class="form-select w-auto d-inline-block" onchange="this.form.submit()">
            <option value="" disabled <?= !$selected_child ? 'selected' : '' ?>>Select a child</option>
            <?php foreach ($children as $child): ?>
                <option value="<?= $child['id'] ?>" <?= ($selected_child == $child['id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars(trim($child['first_name'].' '.($child['middle_name'] ?: '').' '.$child['last_name'])) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <?php if ($selected_child && !empty($age_groups)): ?>
            <label for="age_group" class="form-label ms-3">Filter by Age</label>
            <select name="age_group" id="age_group" class="form-select w-auto d-inline-block" onchange="this.form.submit()">
                <option value="" <?= !$filter_age ? 'selected' : '' ?>>All Ages</option>
                <?php foreach ($age_groups as $age): ?>
                    <option value="<?= $age ?>" <?= ($filter_age == $age) ? 'selected' : '' ?>><?= $age ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
    </form>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <?php if (!$selected_child): ?>
        <div class="alert alert-info">Please select a child to view milestones.</div>
    <?php elseif (empty($records)): ?>
        <div class="alert alert-warning">No milestones found.</div>
    <?php else: ?>
        <form method="POST">
            <table class="table table-bordered table-striped">
                <thead class="table-light">
                    <tr>
                        <th>Age Group</th>
                        <th>Category</th>
                        <th>Milestone</th>
                        <th>Achieved</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $current_age_group = '';
                    foreach ($records as $row): 
                        if ($current_age_group !== $row['age_group']):
                            $current_age_group = $row['age_group'];
                    ?>
                    <tr class="age-group-header">
                        <td colspan="5" class="bg-light fw-bold"><?= htmlspecialchars($current_age_group) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="<?= $row['achieved'] ? 'table-success' : '' ?>">
                        <td><?= htmlspecialchars($row['age_group']) ?></td>
                        <td><?= htmlspecialchars(ucwords(str_replace('_',' ',$row['milestone_category']))) ?></td>
                        <td><?= htmlspecialchars($row['description']) ?></td>
                        <td class="text-center">
                            <?php if ($role === 'parent'): ?>
                                <input type="checkbox" name="records[<?= $row['milestone_id'] ?>][achieved]" value="1" <?= $row['achieved'] ? 'checked' : '' ?>>
                            <?php else: ?>
                                <input type="checkbox" disabled <?= $row['achieved'] ? 'checked' : '' ?>>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($role === 'parent'): ?>
                                <input type="text" name="records[<?= $row['milestone_id'] ?>][notes]" class="form-control" value="<?= htmlspecialchars($row['notes']) ?>">
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($row['notes']) ?>" disabled>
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

<style>
.age-group-header td {
    padding: 8px;
    font-size: 1.1em;
}
tr.table-success td {
    background-color: #d1e7dd !important;
}
</style>
