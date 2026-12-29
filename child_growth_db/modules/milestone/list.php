<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');
require_once(__DIR__ . '/../../includes/helpers.php');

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
    foreach ($_POST['records'] as $data) {
        $milestone_name = $data['milestone_name'] ?? '';
        $achieved = !empty($data['achieved']);
        $notes = !empty($data['notes']) ? $data['notes'] : null;

        $chk = $conn->prepare("SELECT id, record_date FROM milestone_record WHERE child_id=:cid AND milestone_name=:mname");
        $chk->execute([':cid'=>$selected_child, ':mname'=>$milestone_name]);
        $exists = $chk->fetch();

        // The record date is the day the milestone was marked as achieved.
        $record_date = $achieved ? ($exists['record_date'] ?? date('Y-m-d')) : null;

        if ($exists) {
            $stmt = $conn->prepare("UPDATE milestone_record SET record_date=:record_date, notes=:notes WHERE id=:id");
            $stmt->execute([':record_date'=>$record_date, ':notes'=>$notes, ':id'=>$exists['id']]);
        } elseif ($achieved || $notes !== null) {
            $stmt = $conn->prepare("INSERT INTO milestone_record (child_id, milestone_name, record_date, notes) VALUES (:cid, :mname, :record_date, :notes)");
            $stmt->execute([':cid'=>$selected_child, ':mname'=>$milestone_name, ':record_date'=>$record_date, ':notes'=>$notes]);
        }
    }
    $success = "Milestone records updated successfully.";
}

$age_groups = [];
if ($selected_child) {
    $stmt = $conn->prepare("SELECT recommended_age FROM milestone GROUP BY recommended_age ORDER BY " . age_order_sql('recommended_age'));
    $stmt->execute();
    $age_groups = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $query = "
        SELECT m.name AS milestone_name, m.recommended_age AS age_group, m.category,
               mr.record_date, mr.notes
        FROM milestone m
        LEFT JOIN milestone_record mr
        ON mr.milestone_name = m.name AND mr.child_id = :cid
    ";
    $params = [':cid'=>$selected_child];

    if ($filter_age) {
        $query .= " WHERE m.recommended_age=:age_group ";
        $params[':age_group'] = $filter_age;
    }

    $query .= " ORDER BY " . age_order_sql('m.recommended_age') . ", m.recommended_age, m.name";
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
                    <option value="<?= htmlspecialchars($age) ?>" <?= ($filter_age == $age) ? 'selected' : '' ?>><?= htmlspecialchars($age) ?></option>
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
                    foreach ($records as $i => $row): 
                        if ($current_age_group !== $row['age_group']):
                            $current_age_group = $row['age_group'];
                    ?>
                    <tr class="age-group-header">
                        <td colspan="5" class="bg-light fw-bold"><?= htmlspecialchars($current_age_group) ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr class="<?= $row['record_date'] ? 'table-success' : '' ?>">
                        <td><?= htmlspecialchars($row['age_group']) ?></td>
                        <td><?= htmlspecialchars(ucwords(str_replace('_',' ',$row['category']))) ?></td>
                        <td>
                            <?= htmlspecialchars($row['milestone_name']) ?>
                            <?php if ($role === 'parent'): ?>
                                <input type="hidden" name="records[<?= $i ?>][milestone_name]" value="<?= htmlspecialchars($row['milestone_name']) ?>">
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <?php if ($role === 'parent'): ?>
                                <input type="checkbox" name="records[<?= $i ?>][achieved]" value="1" <?= $row['record_date'] ? 'checked' : '' ?>>
                            <?php else: ?>
                                <input type="checkbox" disabled <?= $row['record_date'] ? 'checked' : '' ?>>
                            <?php endif; ?>
                            <?php if ($row['record_date']): ?>
                                <div class="small"><?= htmlspecialchars($row['record_date']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($role === 'parent'): ?>
                                <input type="text" name="records[<?= $i ?>][notes]" class="form-control" value="<?= htmlspecialchars($row['notes'] ?? '') ?>">
                            <?php else: ?>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($row['notes'] ?? '') ?>" disabled>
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
