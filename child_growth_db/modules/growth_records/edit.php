<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];
$id = $_GET['id'] ?? null;
$child_id_from_url = $_GET['child_id'] ?? null; // Get child_id from URL

if (!$id) {
    $redirect_url = "list.php" . ($child_id_from_url ? "?child_id=" . $child_id_from_url : "");
    header("Location: " . $redirect_url);
    exit;
}

$stmt = $conn->prepare("
    SELECT gr.*, c.parent_id 
    FROM growth_record gr
    JOIN child c ON gr.child_id = c.id
    WHERE gr.id = :id
");
$stmt->execute([':id' => $id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record || $record['parent_id'] != $parent_id) {
    $redirect_url = "list.php" . ($child_id_from_url ? "?child_id=" . $child_id_from_url : "");
    header("Location: " . $redirect_url);
    exit;
}

$errors = [];
$success = "";

$stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name FROM child WHERE parent_id = :parent_id ORDER BY first_name, last_name");
$stmt->execute([':parent_id' => $parent_id]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $child_id = $_POST['child_id'] ?? '';
    $record_date = $_POST['record_date'] ?? '';
    $height_cm = $_POST['height_cm'] ?? '';
    $weight_kg = $_POST['weight_kg'] ?? '';

    if (!$child_id || !in_array($child_id, array_column($children, 'id'))) {
        $errors[] = "Please select a valid child.";
    }
    if (!$record_date) {
        $errors[] = "Record date is required.";
    }
    if (!is_numeric($height_cm) || $height_cm <= 0) {
        $errors[] = "Enter a valid height (cm).";
    }
    if (!is_numeric($weight_kg) || $weight_kg <= 0) {
        $errors[] = "Enter a valid weight (kg).";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE growth_record SET record_date = :record_date, height_cm = :height_cm, weight_kg = :weight_kg, child_id = :child_id WHERE id = :id");
        $stmt->execute([
            ':record_date' => $record_date,
            ':height_cm' => $height_cm,
            ':weight_kg' => $weight_kg,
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
    <h2>Edit Growth Record</h2>
    <a href="list.php<?= $child_id_from_url ? '?child_id=' . htmlspecialchars($child_id_from_url) : '' ?>" class="btn btn-secondary mb-3">← Back to Growth Records</a>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?=htmlspecialchars($e)?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated']) && $_GET['updated'] == 1): ?>
        <div class="alert alert-success">Growth record updated successfully.</div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="mb-3">
            <label for="child_id" class="form-label">Child <span class="text-danger">*</span></label>
            <select name="child_id" id="child_id" class="form-select" required>
                <?php foreach ($children as $child): ?>
                    <option value="<?= $child['id'] ?>" <?= ($record['child_id'] == $child['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars(trim($child['first_name'] . ' ' . ($child['middle_name'] ?: '') . ' ' . $child['last_name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="record_date" class="form-label">Record Date <span class="text-danger">*</span></label>
            <input type="date" id="record_date" name="record_date" required class="form-control" value="<?= htmlspecialchars($record['record_date']) ?>">
        </div>

        <div class="mb-3">
            <label for="height_cm" class="form-label">Height (cm) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" id="height_cm" name="height_cm" required class="form-control" value="<?= htmlspecialchars($record['height_cm']) ?>">
        </div>

        <div class="mb-3">
            <label for="weight_kg" class="form-label">Weight (kg) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" id="weight_kg" name="weight_kg" required class="form-control" value="<?= htmlspecialchars($record['weight_kg']) ?>">
        </div>

        <button type="submit" class="btn btn-primary">Update Record</button>
    </form>
</div>

