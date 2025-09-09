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
        $stmt = $conn->prepare("INSERT INTO growth_record (record_date, height_cm, weight_kg, child_id) VALUES (:record_date, :height_cm, :weight_kg, :child_id)");
        $stmt->execute([
            ':record_date' => $record_date,
            ':height_cm' => $height_cm,
            ':weight_kg' => $weight_kg,
            ':child_id' => $child_id,
        ]);
        
        header("Location: list.php?child_id=" . $child_id . "&added=1");
        exit;
    }
}

?>

<?php include '../../includes/header.php'; ?>

<style>
body, .container {
    background-color: #e6f4ea;
}

.btn-primary {
    background-color: #6fdc6f;
    border-color: #6fdc6f;
    color: #004d00;
}
.btn-primary:hover {
    background-color: #57c857;
    border-color: #57c857;
}

.btn-secondary {
    background-color: #c2f0c2;
    border-color: #b0e6b0;
    color: #004d00;
}
.btn-secondary:hover {
    background-color: #a8e6a3;
    border-color: #98d898;
    color: #004d00;
}

.alert-success {
    background-color: #d4f2d4;
    border-color: #c2f0c2;
    color: #004d00;
}

.alert-danger {
    background-color: #ffd6d6;
    border-color: #ffb3b3;
    color: #4d0000;
}
</style>

<div class="container mt-4">
    <h2>Add Growth Record</h2>
    <a href="list.php<?= $preselected_child_id ? '?child_id=' . htmlspecialchars($preselected_child_id) : '' ?>" class="btn btn-secondary mb-3"> ← Back to Growth Records</a>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?=htmlspecialchars($e)?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['added']) && $_GET['added'] == 1): ?>
        <div class="alert alert-success">Growth record added successfully.</div>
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
            <label for="record_date" class="form-label">Record Date <span class="text-danger">*</span></label>
            <input type="date" id="record_date" name="record_date" required class="form-control" value="<?= htmlspecialchars($_POST['record_date'] ?? date('Y-m-d')) ?>">
        </div>

        <div class="mb-3">
            <label for="height_cm" class="form-label">Height (cm) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" id="height_cm" name="height_cm" required class="form-control" value="<?= htmlspecialchars($_POST['height_cm'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label for="weight_kg" class="form-label">Weight (kg) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" id="weight_kg" name="weight_kg" required class="form-control" value="<?= htmlspecialchars($_POST['weight_kg'] ?? '') ?>">
        </div>

        <button type="submit" class="btn btn-primary">Add Record</button>
    </form>
</div>
