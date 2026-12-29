<?php
session_start();
require_once("../../../configuration/child_growth_db.php");
include("../../../includes/header.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];
$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $child_id   = $_POST['child_id'];
    $doctor_id  = $_POST['doctor_id'];
    $date       = $_POST['consultation_date'];
    $reason     = $_POST['reason'];

    $child_check = $conn->prepare("SELECT 1 FROM child WHERE id = :id AND parent_id = :pid");
    $child_check->execute([':id' => $child_id, ':pid' => $parent_id]);
    $valid_child = $child_check->fetchColumn();

    $doctor_check = $conn->prepare("SELECT 1 FROM web_user WHERE id = :id AND role = 'doctor'");
    $doctor_check->execute([':id' => $doctor_id]);
    $valid_doctor = $doctor_check->fetchColumn();

    if (!$valid_child || !$valid_doctor) {
        $message = "<div class='alert alert-danger mt-3'>Please select a valid child and doctor.</div>";
    } else {
        try {
            $stmt = $conn->prepare("INSERT INTO consultation 
                (child_id, doctor_id, consultation_date, reason, status) 
                VALUES (:child_id, :doctor_id, :date, :reason, 'pending')");

            if ($stmt->execute([
                ':child_id' => $child_id,
                ':doctor_id' => $doctor_id,
                ':date' => $date,
                ':reason' => $reason
            ])) {
                $message = "<div class='alert alert-success mt-3'>Consultation requested successfully!</div>";
            } else {
                $message = "<div class='alert alert-danger mt-3'>Failed to request consultation.</div>";
            }
        } catch (PDOException $e) {
            $message = "<div class='alert alert-danger mt-3'>Error: " . $e->getMessage() . "</div>";
        }
    }
}

$child_stmt = $conn->prepare("SELECT id, first_name, last_name FROM child WHERE parent_id = :pid");
$child_stmt->execute([':pid' => $parent_id]);
$children = $child_stmt->fetchAll(PDO::FETCH_ASSOC);

$doctor_stmt = $conn->query("SELECT id, first_name, last_name FROM web_user WHERE role = 'doctor'");
$doctors = $doctor_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="container mt-5">
    <h2>Request Consultation</h2>
    <a href="list.php" class="btn btn-secondary mb-3">← Back to Consultations</a>

    <?= $message; ?>

    <form method="POST" class="card p-4 shadow rounded">
        <div class="mb-3">
            <label for="child_id" class="form-label">Select Child</label>
            <select name="child_id" id="child_id" class="form-select" required>
                <option value="">-- Select Child --</option>
                <?php foreach ($children as $child): ?>
                    <option value="<?= $child['id']; ?>">
                        <?= htmlspecialchars($child['first_name'] . " " . $child['last_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="doctor_id" class="form-label">Select Doctor</label>
            <select name="doctor_id" id="doctor_id" class="form-select" required>
                <option value="">-- Select Doctor --</option>
                <?php foreach ($doctors as $doctor): ?>
                    <option value="<?= $doctor['id']; ?>">
                        <?= htmlspecialchars($doctor['first_name'] . " " . $doctor['last_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label for="consultation_date" class="form-label">Consultation Date</label>
            <input type="datetime-local" name="consultation_date" id="consultation_date" class="form-control" required>
        </div>

        <div class="mb-3">
            <label for="reason" class="form-label">Reason for Consultation</label>
            <textarea name="reason" id="reason" rows="3" class="form-control" required></textarea>
        </div>

        <button type="submit" class="btn btn-primary">Request Consultation</button>
    </form>
</div>