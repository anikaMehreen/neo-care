<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'];

    if (!$email) {
        $errors[] = "Please enter a valid email.";
    }
    if (empty($password)) {
        $errors[] = "Please enter your password.";
    }

    if (empty($errors)) {
        $stmt = $conn->prepare("SELECT id, first_name, role, password FROM web_user WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'parent') {
                header("Location: ../../modules/dashboard/parent_dashboard.php");
                exit();
            } elseif ($user['role'] === 'doctor') {
                header("Location: ../../modules/dashboard/doctor_dashboard.php");
                exit();
            } else {
                $errors[] = "Invalid user role.";
            }
        } else {
            $errors[] = "Incorrect email or password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Login - Child Growth Monitoring</title>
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
        <div class="col-md-5">

            <div class="card shadow-sm">
                <div class="card-header">
                    <h4 class="mb-0">User Login</h4>
                </div>
                <div class="card-body">

                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                <?php foreach ($errors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form method="POST" novalidate>

                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" id="email" name="email" required
                                class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" />
                        </div>

                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" id="password" name="password" required class="form-control" />
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Login</button>
                        <div class="mt-3 text-center">
                            Don't have an account? <a href="register.php">Register here</a>.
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
