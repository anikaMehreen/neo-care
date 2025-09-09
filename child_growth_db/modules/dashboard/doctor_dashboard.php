<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    header("Location: ../auth/login.php");
    exit;
}

include '../../includes/header.php';
?>

<style>
.dashboard-btn {
    border-radius: 12px;
    border: none;
    transition: all 0.3s ease;
    font-weight: 700;
    padding: 1.5rem 0.5rem !important;
    box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    color: #1a331a !important;
    text-align: center;
}
.dashboard-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 15px rgba(0,0,0,0.1);
    opacity: 0.9;
}

.btn-consultations { background-color: #CCCCFF; }
.btn-assigned-children { background-color: #A2CDF2; }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Welcome, Dr. <?= htmlspecialchars($_SESSION['first_name']); ?></h2>
    </div>

    <div class="row mt-4 g-3">
        <div class="col-md-6">
            <a href="../consultation/doctor/list.php" class="btn dashboard-btn btn-consultations w-100 py-3">
                View Consultations
            </a>
        </div>
        <div class="col-md-6">
            <a href="../consultation/doctor/list_assigned_children.php" class="btn dashboard-btn btn-assigned-children w-100 py-3">
                View Assigned Children
            </a>
        </div>
    </div>
</div>
