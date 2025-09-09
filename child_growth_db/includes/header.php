<?php
require_once(__DIR__ . '/../configuration/child_growth_db.php');

if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Neo Care</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background-color: #f1fdf1;
    }

    .navbar {
      background-color: #81c784 !important;
    }

    .navbar .nav-link,
    .navbar .navbar-brand {
      color: #fff !important;
      font-weight: 500;
    }

    h1,
    h2,
    h3,
    h4,
    h5 {
      color: #2e7d32;
    }

    .btn-primary {
      background-color: #81c784;
      border-color: #66bb6a;
    }

    .btn-primary:hover {
      background-color: #66bb6a;
      border-color: #4caf50;
    }

    .btn-secondary {
      background-color: #a5d6a7;
      border-color: #81c784;
      color: #1b5e20;
    }

    .btn-secondary:hover {
      background-color: #81c784;
      border-color: #66bb6a;
      color: #fff;
    }

    .table thead {
      background-color: #c8e6c9 !important;
      color: #1b5e20;
    }

    .alert-info {
      background-color: #dcedc8;
      color: #33691e;
      border-color: #c5e1a5;
    }

    .card {
      border-radius: 1rem;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05);
    }

    label {
      font-weight: 500;
      color: #2e7d32;
    }
  </style>

</head>

<body>
  <nav class="navbar navbar-expand-lg">
    <div class="container-fluid">
      <a class="navbar-brand" href="#">Neo Care</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-center">
          <?php if (isset($_SESSION['user_id'])): ?>
            <li class="nav-item">
              <a class="nav-link" href="/child_growth_db/modules/auth/logout.php">Logout</a>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="nav-link" href="/child_growth_db/modules/auth/login.php">Login</a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </nav>
  <div class="container mt-4">