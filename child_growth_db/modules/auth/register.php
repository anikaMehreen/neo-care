<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $first_name = trim($_POST['first_name']);
    $middle_name = trim($_POST['middle_name']);
    $last_name = trim($_POST['last_name']);
    $role = $_POST['role'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);

    if (!$email) $errors[] = "Valid email is required.";
    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (!in_array($role, ['parent', 'doctor'])) $errors[] = "Role must be parent or doctor.";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters.";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match.";

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id FROM web_user WHERE email = :email");
        $stmt->execute(['email' => $email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Email already registered.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO web_user (email, first_name, middle_name, last_name, role, password, phone) VALUES (:email, :first_name, :middle_name, :last_name, :role, :password, :phone)");
            $inserted = $stmt->execute([
                'email' => $email,
                'first_name' => $first_name,
                'middle_name' => $middle_name,
                'last_name' => $last_name,
                'role' => $role,
                'password' => $hashed_password,
                'phone' => $phone
            ]);
            if ($inserted) {
                $success = "Registration successful! You can now <a href='login.php'>login</a>.";
            } else {
                $errors[] = "Something went wrong, please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register - Child Growth Monitoring</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <style>
        body {
            background-color: #f1fdf1; 
        }
        .card-header {
            background-color: #90ee90 !important; 
            color: #004d00 !important; 
        }
        .btn-primary {
            background-color: #90ee90 !important;
            border-color: #90ee90 !important;
            color: #004d00 !important;
            font-weight: bold;
        }
        .btn-primary:hover {
            background-color: #76d976 !important;
            border-color: #76d976 !important;
        }
        a {
            color: #008000;
        }
        a:hover {
            color: #005700;
        }
    </style>
</head>
<body>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <div class="card shadow-sm">
                <div class="card-header">
                    <h4 class="mb-0">User Registration</h4>
                </div>
                <div class="card-body">

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $e): ?>
                                    <li><?=htmlspecialchars($e)?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>

                    <form method="POST" novalidate>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" id="email" name="email" required
                                class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
                        </div>

                        <div class="row">
                            <div class="mb-3 col-md-4">
                                <label for="first_name" class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" id="first_name" name="first_name" required
                                    class="form-control" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" />
                            </div>
                            <div class="mb-3 col-md-4">
                                <label for="middle_name" class="form-label">Middle Name</label>
                                <input type="text" id="middle_name" name="middle_name"
                                    class="form-control" value="<?= htmlspecialchars($_POST['middle_name'] ?? '') ?>" />
                            </div>
                            <div class="mb-3 col-md-4">
                                <label for="last_name" class="form-label">Last Name <span class="text-danger">*</span></label>
                                <input type="text" id="last_name" name="last_name" required
                                    class="form-control" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" />
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="role" class="form-label">Role <span class="text-danger">*</span></label>
                            <select id="role" name="role" required class="form-select">
                                <option value="" disabled <?= !isset($_POST['role']) ? 'selected' : '' ?>>Select Role</option>
                                <option value="parent" <?= (($_POST['role'] ?? '') === 'parent') ? 'selected' : '' ?>>Parent</option>
                                <option value="doctor" <?= (($_POST['role'] ?? '') === 'doctor') ? 'selected' : '' ?>>Doctor</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" id="phone" name="phone"
                                class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" />
                        </div>

                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                                <input type="password" id="password" name="password" required class="form-control" />
                            </div>
                            <div class="mb-3 col-md-6">
                                <label for="confirm_password" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                                <input type="password" id="confirm_password" name="confirm_password" required class="form-control" />
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Register</button>
                        <div class="mt-3 text-center">
                            Already registered? <a href="login.php">Login here</a>.
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
