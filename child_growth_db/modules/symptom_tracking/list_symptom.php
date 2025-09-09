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
$symptoms = [];
$selected_child = $_GET['child_id'] ?? null;

$validSortColumns = ['child_name', 'log_date', 'symptom', 'severity'];
$sort = $_GET['sort'] ?? 'log_date';
$order = $_GET['order'] ?? 'desc';
if (!in_array($sort, $validSortColumns)) $sort = 'log_date';
$order = strtolower($order) === 'asc' ? 'ASC' : 'DESC';

$sortColumnMap = [
    'child_name' => 'c.first_name',
    'log_date' => 'sl.log_date',
    'symptom' => 'sl.symptom',
    'severity' => 'sl.severity',
];
$orderBy = $sortColumnMap[$sort] . " " . $order;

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

if ($selected_child) {
    $sql = "
        SELECT sl.*, c.first_name, c.middle_name, c.last_name
        FROM symptom_log sl
        JOIN child c ON sl.child_id = c.id
        WHERE c.id = :child_id
        ORDER BY $orderBy
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':child_id' => $selected_child]);
    $symptoms = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
.badge-low { background-color: #a8e6a3; color: #004d00; }
.badge-medium { background-color: #ffd966; color: #664d00; }
.badge-high { background-color: #ff9999; color: #4d0000; }
th a { color: #004d00; text-decoration: none; font-weight: bold; margin-left: 4px; }
th a:hover { color: #002600; }
.table thead { background-color: #d4f2d4; color: #004d00; }
.table tbody tr:hover { background-color: #e0f6e0; }
</style>

<div class="container mt-4">
    <h2>Symptom Tracking</h2>
    <a href="../dashboard/<?= $role ?>_dashboard.php" class="btn btn-secondary mb-3">← Back to Dashboard</a>

    <?php if ($role === 'parent'): ?>
        <a href="add_symptom.php" class="btn btn-primary mb-3 ms-2">Add New Symptom</a>
    <?php endif; ?>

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
    </form>

    <?php if (!$selected_child): ?>
        <div class="alert alert-info">Please select a child to view symptom logs.</div>
    <?php elseif (empty($symptoms)): ?>
        <div class="alert alert-warning">No symptom records found.</div>
    <?php else: ?>
        <table class="table table-bordered table-striped">
            <thead class="table-light">
                <tr>
                    <th>
                        Child Name
                        <a href="?child_id=<?= $selected_child ?>&sort=child_name&order=asc">&#9650;</a>
                        <a href="?child_id=<?= $selected_child ?>&sort=child_name&order=desc">&#9660;</a>
                    </th>
                    <th>
                        Log Date
                        <a href="?child_id=<?= $selected_child ?>&sort=log_date&order=asc">&#9650;</a>
                        <a href="?child_id=<?= $selected_child ?>&sort=log_date&order=desc">&#9660;</a>
                    </th>
                    <th>
                        Symptom
                        <a href="?child_id=<?= $selected_child ?>&sort=symptom&order=asc">&#9650;</a>
                        <a href="?child_id=<?= $selected_child ?>&sort=symptom&order=desc">&#9660;</a>
                    </th>
                    <th>
                        Severity
                        <a href="?child_id=<?= $selected_child ?>&sort=severity&order=asc">&#9650;</a>
                        <a href="?child_id=<?= $selected_child ?>&sort=severity&order=desc">&#9660;</a>
                    </th>
                    <?php if ($role === 'parent'): ?><th>Actions</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($symptoms as $symptom): ?>
                    <tr>
                        <td><?= htmlspecialchars(trim($symptom['first_name'].' '.($symptom['middle_name'] ?: '').' '.$symptom['last_name'])) ?></td>
                        <td><?= htmlspecialchars($symptom['log_date']) ?></td>
                        <td><?= htmlspecialchars($symptom['symptom']) ?></td>
                        <td>
                            <span class="badge badge-<?= $symptom['severity'] ?>">
                                <?= ucfirst(htmlspecialchars($symptom['severity'])) ?>
                            </span>
                        </td>
                        <?php if ($role === 'parent'): ?>
                        <td>
                            <a href="edit_symptom.php?id=<?= $symptom['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                            <a href="delete_symptom.php?id=<?= $symptom['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this symptom record?');">Delete</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
