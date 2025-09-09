<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: list_symptom.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT sl.*, c.parent_id 
    FROM symptom_log sl
    JOIN child c ON sl.child_id = c.id
    WHERE sl.id = :id
");
$stmt->execute([':id' => $id]);
$symptom = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$symptom || $symptom['parent_id'] != $parent_id) {
    header("Location: list_symptom.php");
    exit;
}

$errors = [];
$success = "";

$stmt = $conn->prepare("SELECT id, first_name, middle_name, last_name FROM child WHERE parent_id = :parent_id ORDER BY first_name, last_name");
$stmt->execute([':parent_id' => $parent_id]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $child_id = $_POST['child_id'] ?? '';
    $log_date = $_POST['log_date'] ?? '';
    $symptom_text = trim($_POST['symptom'] ?? '');
    $severity = $_POST['severity'] ?? '';

    if (!$child_id || !in_array($child_id, array_column($children, 'id'))) {
        $errors[] = "Please select a valid child.";
    }
    if (!$log_date) {
        $errors[] = "Log date is required.";
    }
    if (empty($symptom_text)) {
        $errors[] = "Symptom description is required.";
    } elseif (strlen($symptom_text) > 100) {
        $errors[] = "Symptom description must be 100 characters or less.";
    }
    if (!in_array($severity, ['low', 'medium', 'high'])) {
        $errors[] = "Please select a valid severity level.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE symptom_log SET log_date = :log_date, symptom = :symptom, severity = :severity, child_id = :child_id WHERE id = :id");
        $stmt->execute([
            ':log_date' => $log_date,
            ':symptom' => $symptom_text,
            ':severity' => $severity,
            ':child_id' => $child_id,
            ':id' => $id,
        ]);
        $success = "Symptom record updated successfully.";
        $stmt = $conn->prepare("SELECT * FROM symptom_log WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $symptom = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

?>

<?php include '../../includes/header.php'; ?>

<div class="container mt-4">
    <h2>Edit Symptom Record</h2>
    <a href="list_symptom.php" class="btn btn-secondary mb-3">Back to Symptom Tracking</a>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul class="mb-0">
                <?php foreach ($errors as $e): ?>
                    <li><?=htmlspecialchars($e)?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php elseif ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="mb-3">
            <label for="child_id" class="form-label">Child <span class="text-danger">*</span></label>
            <select name="child_id" id="child_id" class="form-select" required>
                <?php foreach ($children as $child): ?>
                    <option value="<?= $child['id'] ?>" <?= ($symptom['child_id'] == $child['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars(trim($child['first_name'] . ' ' . ($child['middle_name'] ?: '') . ' ' . $child['last_name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="log_date" class="form-label">Log Date <span class="text-danger">*</span></label>
            <input type="date" id="log_date" name="log_date" required class="form-control" value="<?= htmlspecialchars($symptom['log_date']) ?>">
        </div>

        <div class="mb-3">
            <label for="symptom" class="form-label">Symptom <span class="text-danger">*</span></label>
            <input type="text" id="symptom" name="symptom" required class="form-control" maxlength="100" value="<?= htmlspecialchars($symptom['symptom']) ?>" placeholder="E.g., Fever, Cough, Rash">
        </div>

        <div class="mb-3">
            <label for="severity" class="form-label">Severity <span class="text-danger">*</span></label>
            <select name="severity" id="severity" class="form-select" required>
                <option value="low" <?= ($symptom['severity'] == 'low') ? 'selected' : '' ?>>Low</option>
                <option value="medium" <?= ($symptom['severity'] == 'medium') ? 'selected' : '' ?>>Medium</option>
                <option value="high" <?= ($symptom['severity'] == 'high') ? 'selected' : '' ?>>High</option>
            </select>
        </div>

        <button type="submit" class="btn btn-primary">Update Symptom Record</button>
    </form>
</div>
