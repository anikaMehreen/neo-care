<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];

$errors = [];
$success = "";

$stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name FROM child WHERE parent_id = :parent_id ORDER BY first_name, last_name");
$stmt->execute([':parent_id' => $parent_id]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

$preselected_child_id = $_GET['child_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $child_id = $_POST['child_id'] ?? '';
    $log_date = $_POST['log_date'] ?? '';
    $wet_count = $_POST['wet_count'] ?? 0;
    $stool_count = $_POST['stool_count'] ?? 0;
    $notes = trim($_POST['notes'] ?? '');

    if (!$child_id || !in_array($child_id, array_column($children, 'id'))) {
        $errors[] = "Please select a valid child.";
    }
    if (!$log_date) {
        $errors[] = "Log date is required.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO toilet_log (child_id, log_date, wet_count, stool_count, notes) VALUES (:child_id, :log_date, :wet_count, :stool_count, :notes)");
        $stmt->execute([
            ':child_id' => $child_id,
            ':log_date' => $log_date,
            ':wet_count' => $wet_count,
            ':stool_count' => $stool_count,
            ':notes' => $notes
        ]);
        
        header("Location: list.php?child_id=" . $child_id . "&added=1");
        exit;
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container mt-4">
    <h2>Add Toilet Log</h2>
    <a href="list.php<?= $preselected_child_id ? '?child_id=' . htmlspecialchars($preselected_child_id) : '' ?>" class="btn btn-secondary mb-3">← Back to Toilet Logs</a>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?=htmlspecialchars($e)?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif (isset($_GET['added']) && $_GET['added'] == 1): ?>
        <div class="alert alert-success">Toilet log added successfully.</div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="mb-3">
            <label for="child_id" class="form-label">Child <span class="text-danger">*</span></label>
            <select name="child_id" id="child_id" class="form-select" required>
                <option value="" disabled <?= !($preselected_child_id || isset($_POST['child_id'])) ? 'selected' : '' ?>>Select a child</option>
                <?php foreach ($children as $child): 
                    $isSelected = false;
                    if (isset($_POST['child_id'])) {
                        $isSelected = ($_POST['child_id'] == $child['id']);
                    } else {
                        $isSelected = ($preselected_child_id == $child['id']);
                    }
                ?>
                    <option value="<?= $child['id'] ?>" <?= $isSelected ? 'selected' : '' ?>>
                        <?= htmlspecialchars(trim($child['first_name'] . ' ' . ($child['middle_name'] ?: '') . ' ' . $child['last_name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="log_date" class="form-label">Log Date <span class="text-danger">*</span></label>
            <input type="date" id="log_date" name="log_date" required class="form-control" value="<?= htmlspecialchars($_POST['log_date'] ?? date('Y-m-d')) ?>">
        </div>

        <div class="mb-3">
            <label for="wet_count" class="form-label">Wet Count</label>
            <input type="number" id="wet_count" name="wet_count" min="0" class="form-control" value="<?= htmlspecialchars($_POST['wet_count'] ?? '0') ?>">
        </div>

        <div class="mb-3">
            <label for="stool_count" class="form-label">Stool Count</label>
            <input type="number" id="stool_count" name="stool_count" min="0" class="form-control" value="<?= htmlspecialchars($_POST['stool_count'] ?? '0') ?>">
        </div>

        <div class="mb-3">
            <label for="notes" class="form-label">Notes</label>
            <textarea id="notes" name="notes" class="form-control" rows="3"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Add Toilet Log</button>
    </form>
</div>
