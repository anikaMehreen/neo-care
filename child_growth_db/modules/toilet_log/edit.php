<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];
$id = $_GET['id'] ?? null;
$child_id_from_url = $_GET['child_id'] ?? null;

if (!$id) {
    $redirect_url = "list.php" . ($child_id_from_url ? "?child_id=" . $child_id_from_url : "");
    header("Location: " . $redirect_url);
    exit;
}

$stmt = $conn->prepare("
    SELECT tl.*, c.parent_id 
    FROM toilet_log tl
    JOIN child c ON tl.child_id = c.id
    WHERE tl.id = :id
");
$stmt->execute([':id' => $id]);
$log = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$log || $log['parent_id'] != $parent_id) {
    $redirect_url = "list.php" . ($child_id_from_url ? "?child_id=" . $child_id_from_url : "");
    header("Location: " . $redirect_url);
    exit;
}

$errors = [];

$stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name FROM child WHERE parent_id = :parent_id ORDER BY first_name, last_name");
$stmt->execute([':parent_id' => $parent_id]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $child_id = $_POST['child_id'] ?? '';
    $log_date = $_POST['log_date'] ?? '';
    $wet_count = $_POST['wet_count'] ?? '';
    $stool_count = $_POST['stool_count'] ?? '';
    $notes = $_POST['notes'] ?? '';

    if (!$child_id || !in_array($child_id, array_column($children, 'id'))) {
        $errors[] = "Please select a valid child.";
    }
    if (!$log_date) {
        $errors[] = "Log date is required.";
    }
    if (!is_numeric($wet_count) || $wet_count < 0) {
        $errors[] = "Enter a valid wet count (0 or more).";
    }
    if (!is_numeric($stool_count) || $stool_count < 0) {
        $errors[] = "Enter a valid stool count (0 or more).";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("
            UPDATE toilet_log 
            SET log_date = :log_date, wet_count = :wet_count, stool_count = :stool_count, notes = :notes, child_id = :child_id
            WHERE id = :id
        ");
        $stmt->execute([
            ':log_date' => $log_date,
            ':wet_count' => $wet_count,
            ':stool_count' => $stool_count,
            ':notes' => $notes,
            ':child_id' => $child_id,
            ':id' => $id,
        ]);

        $redirect_child_id = $child_id_from_url ?: $child_id;
        header("Location: list.php?child_id=" . $redirect_child_id . "&updated=1");
        exit;
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container mt-4">
    <h2>Edit Toilet Log</h2>
    <a href="list.php<?= $child_id_from_url ? '?child_id=' . htmlspecialchars($child_id_from_url) : '' ?>" class="btn btn-secondary mb-3">← Back to list</a>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?= htmlspecialchars($e) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated']) && $_GET['updated'] == 1): ?>
        <div class="alert alert-success">Toilet log updated successfully.</div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="mb-3">
            <label for="child_id" class="form-label">Child <span class="text-danger">*</span></label>
            <select name="child_id" id="child_id" class="form-select" required>
                <?php foreach ($children as $child): ?>
                    <option value="<?= $child['id'] ?>" <?= ($log['child_id'] == $child['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars(trim($child['first_name'] . ' ' . ($child['middle_name'] ?: '') . ' ' . $child['last_name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="log_date" class="form-label">Log Date <span class="text-danger">*</span></label>
            <input type="date" id="log_date" name="log_date" class="form-control" required value="<?= htmlspecialchars($log['log_date']) ?>">
        </div>

        <div class="mb-3">
            <label for="wet_count" class="form-label">Wet Count</label>
            <input type="number" id="wet_count" name="wet_count" class="form-control" min="0" value="<?= htmlspecialchars($log['wet_count']) ?>">
        </div>

        <div class="mb-3">
            <label for="stool_count" class="form-label">Stool Count</label>
            <input type="number" id="stool_count" name="stool_count" class="form-control" min="0" value="<?= htmlspecialchars($log['stool_count']) ?>">
        </div>

        <div class="mb-3">
            <label for="notes" class="form-label">Notes</label>
            <textarea id="notes" name="notes" class="form-control"><?= htmlspecialchars($log['notes']) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Update Log</button>
    </form>
</div>
