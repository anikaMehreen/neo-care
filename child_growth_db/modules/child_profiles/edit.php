<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: list.php");
    exit;
}

$child_id = (int)$_GET['id'];
$errors = [];
$success = '';

$stmt = $conn->prepare("SELECT * FROM child WHERE id = :child_id AND parent_id = :parent_id");
$stmt->execute([':child_id' => $child_id, ':parent_id' => $parent_id]);
$child = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$child) {
    header("Location: list.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $gender = $_POST['gender'] ?? '';
    $dob = $_POST['date_of_birth'] ?? '';

    if ($first_name === '') {
        $errors[] = "First name is required.";
    }
    if ($last_name === '') {
        $errors[] = "Last name is required.";
    }
    if (!in_array($gender, ['male', 'female', 'other'])) {
        $errors[] = "Please select a valid gender.";
    }
    if ($dob === '') {
        $errors[] = "Date of birth is required.";
    } 

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE child SET first_name = :first_name, middle_name = :middle_name, last_name = :last_name, gender = :gender, date_of_birth = :dob WHERE id = :child_id AND parent_id = :parent_id");
        $result = $stmt->execute([
            ':first_name' => $first_name,
            ':middle_name' => $middle_name !== '' ? $middle_name : null,
            ':last_name' => $last_name,
            ':gender' => $gender,
            ':dob' => $dob,
            ':child_id' => $child_id,
            ':parent_id' => $parent_id,
        ]);

        if ($result) {
            header("Location: list.php?msg=updated");
            exit;
        } else {
            $errors[] = "Database error: Could not update child.";
        }
    }
} else {
    $_POST['first_name'] = $child['first_name'];
    $_POST['middle_name'] = $child['middle_name'];
    $_POST['last_name'] = $child['last_name'];
    $_POST['gender'] = $child['gender'];
    $_POST['date_of_birth'] = $child['date_of_birth'];
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container mt-4">
    <h2>Edit Child</h2>

    <?php if ($errors): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?=htmlspecialchars($e)?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" novalidate>
        <div class="mb-3">
            <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
            <input type="text" id="first_name" name="first_name" class="form-control" required value="<?=htmlspecialchars($_POST['first_name'] ?? '')?>">
        </div>
        <div class="mb-3">
            <label for="middle_name" class="form-label">Middle Name</label>
            <input type="text" id="middle_name" name="middle_name" class="form-control" value="<?=htmlspecialchars($_POST['middle_name'] ?? '')?>">
        </div>
        <div class="mb-3">
            <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
            <input type="text" id="last_name" name="last_name" class="form-control" required value="<?=htmlspecialchars($_POST['last_name'] ?? '')?>">
        </div>
        <div class="mb-3">
            <label for="gender" class="form-label">Gender <span class="text-danger">*</span></label>
            <select id="gender" name="gender" class="form-select" required>
                <option value="" disabled <?= (!isset($_POST['gender'])) ? 'selected' : '' ?>>Select gender</option>
                <option value="male" <?= (($_POST['gender'] ?? '') === 'male') ? 'selected' : '' ?>>Male</option>
                <option value="female" <?= (($_POST['gender'] ?? '') === 'female') ? 'selected' : '' ?>>Female</option>
                <option value="other" <?= (($_POST['gender'] ?? '') === 'other') ? 'selected' : '' ?>>Other</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="date_of_birth" class="form-label">Date of Birth <span class="text-danger">*</span></label>
            <input type="date" id="date_of_birth" name="date_of_birth" class="form-control" required value="<?=htmlspecialchars($_POST['date_of_birth'] ?? '')?>">
        </div>
        <button type="submit" class="btn btn-primary">Update Child</button>
        <a href="list.php" class="btn btn-secondary ms-2">Cancel</a>
    </form>
</div>

