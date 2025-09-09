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

if ($role === 'parent') {
    $stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name, date_of_birth 
                            FROM child WHERE parent_id = :pid ORDER BY first_name, last_name");
    $stmt->execute([':pid' => $user_id]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($selected_child) {
        $chk = $conn->prepare("SELECT date_of_birth FROM child WHERE id=:cid AND parent_id=:pid");
        $chk->execute([':cid'=>$selected_child, ':pid'=>$user_id]);
        if (!$chk->fetch(PDO::FETCH_ASSOC)) $selected_child = null;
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

$validSortColumns = ['log_date', 'stool_count', 'wet_count'];
$sort = $_GET['sort'] ?? 'log_date';
$order = $_GET['order'] ?? 'desc';

if (!in_array($sort, $validSortColumns)) $sort = 'log_date';
$order = strtolower($order) === 'asc' ? 'ASC' : 'DESC';

$sortColumnMap = [
    'log_date' => 't.log_date',
    'stool_count' => 't.stool_count',
    'wet_count' => 't.wet_count',
];

$orderBy = $sortColumnMap[$sort] . " " . $order;

if ($selected_child) {
    $sql = "
        SELECT t.*, c.first_name, c.middle_name, c.last_name
        FROM toilet_log t
        JOIN child c ON t.child_id = c.id
        WHERE c.id = :child_id
        ORDER BY $orderBy
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':child_id' => $selected_child]);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

include '../../includes/header.php';
?>

<style>
body, .container { background-color: #e6f4ea; }
.card, .table { border-radius: 10px; border-color: #c2f0c2; }
.card-header { background-color: #a8e6a3; color: #004d00; font-weight: bold; }

.btn-primary { background-color: #6fdc6f; border-color: #6fdc6f; color: #004d00; }
.btn-primary:hover { background-color: #57c857; border-color: #57c857; }

.btn-secondary { background-color: #c2f0c2; border-color: #b0e6b0; color: #004d00; }
.btn-secondary:hover { background-color: #a8e6a3; border-color: #98d898; color: #004d00; }

.btn-edit { background-color: #b0f0b0; border-color: #a0e6a0; color: #004d00; }
.btn-edit:hover { background-color: #98e698; border-color: #85d885; color: #004d00; }

.btn-delete { background-color: #ffb3b3; border-color: #ff9999; color: #4d0000; }
.btn-delete:hover { background-color: #ff9999; border-color: #e68a8a; color: #4d0000; }

th a { color: #004d00; text-decoration: none; font-weight: bold; margin-left: 4px; }
th a:hover { color: #002600; }

.table thead { background-color: #d4f2d4; color: #004d00; }
.table tbody tr:hover { background-color: #e0f6e0; }
</style>

<div class="container mt-4">
    <h2>Toilet Logs</h2>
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
        <input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
        <input type="hidden" name="order" value="<?= htmlspecialchars($order) ?>">
    </form>

    <?php if (isset($_GET['updated']) && $_GET['updated'] == 1): ?>
        <div class="alert alert-success">Toilet log updated successfully.</div>
    <?php endif; ?>

    <?php if (!$selected_child): ?>
        <div class="alert alert-info">Please select a child to view toilet logs.</div>
    <?php elseif (empty($records)): ?>
        <div class="alert alert-info">No toilet logs found for this child.</div>
        <?php if ($role === 'parent'): ?>
            <a href="add.php?child_id=<?= $selected_child ?>" class="btn btn-primary mb-3">Add New Toilet Log</a>
        <?php endif; ?>
    <?php else: ?>
        <?php if ($role === 'parent'): ?>
            <a href="add.php?child_id=<?= $selected_child ?>" class="btn btn-primary mb-3">Add New Toilet Log</a>
        <?php endif; ?>

        <table class="table table-bordered table-striped">
            <thead class="table-light">
                <tr>
                    <th>
                        Log Date
                        <a href="?child_id=<?= $selected_child ?>&sort=log_date&order=asc">&#9650;</a>
                        <a href="?child_id=<?= $selected_child ?>&sort=log_date&order=desc">&#9660;</a>
                    </th>
                    <th>
                        Stool Count
                        <a href="?child_id=<?= $selected_child ?>&sort=stool_count&order=asc">&#9650;</a>
                        <a href="?child_id=<?= $selected_child ?>&sort=stool_count&order=desc">&#9660;</a>
                    </th>
                    <th>
                        Wet Count
                        <a href="?child_id=<?= $selected_child ?>&sort=wet_count&order=asc">&#9650;</a>
                        <a href="?child_id=<?= $selected_child ?>&sort=wet_count&order=desc">&#9660;</a>
                    </th>
                    <th>Notes</th>
                    <?php if ($role === 'parent'): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $record): ?>
                    <tr>
                        <td><?= htmlspecialchars($record['log_date']) ?></td>
                        <td><?= htmlspecialchars($record['stool_count']) ?></td>
                        <td><?= htmlspecialchars($record['wet_count']) ?></td>
                        <td><?= nl2br(htmlspecialchars($record['notes'])) ?></td>
                        <?php if ($role === 'parent'): ?>
                        <td>
                            <a href="edit.php?id=<?= $record['id'] ?>&child_id=<?= $selected_child ?>" class="btn btn-sm btn-edit">Edit</a>
                            <a href="delete.php?id=<?= $record['id'] ?>&child_id=<?= $selected_child ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this record?');">Delete</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
