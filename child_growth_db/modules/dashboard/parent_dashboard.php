<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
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
}
.dashboard-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 15px rgba(0,0,0,0.1);
    opacity: 0.9;
}
.btn-child-profiles { background-color: #A2CDF2; }
.btn-growth-records { background-color: #FFA681; }
.btn-toilet-logs { background-color: #FEDD6A; }
.btn-symptom-tracking { background-color: #F2809F; }
.btn-vaccination { background-color: #A67665; }
.btn-nutrition { background-color: #FBCEB1; }
.btn-milestone { background-color: #DEDB10; }
.btn-messages { background-color: #FFFFE0; }
.btn-consultations { background-color: #CCCCFF; }
</style>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2>Welcome, <?= htmlspecialchars($_SESSION['first_name']); ?></h2>
    </div>

    <div class="row mt-4 g-3">
        <div class="col-md-4">
            <a href="../child_profiles/list.php" class="btn dashboard-btn btn-child-profiles w-100 py-3">Manage Child Profiles</a>
        </div>
        <div class="col-md-4">
            <a href="../growth_records/list.php" class="btn dashboard-btn btn-growth-records w-100 py-3">Growth Records</a>
        </div>
        <div class="col-md-4">
            <a href="../toilet_log/list.php" class="btn dashboard-btn btn-toilet-logs w-100 py-3">Toilet Logs</a>
        </div>
        <div class="col-md-4">
            <a href="../symptom_tracking/list_symptom.php" class="btn dashboard-btn btn-symptom-tracking w-100 py-3">Symptom Tracking</a>
        </div>
        <div class="col-md-4">
            <a href="../vaccination/list_records.php" class="btn dashboard-btn btn-vaccination w-100 py-3">Vaccination Records</a>
        </div>
        <div class="col-md-4">
            <a href="../milestone/list.php" class="btn dashboard-btn btn-milestone w-100 py-3">Milestone Records</a>
        </div>
            <div class="col-md-4">
            <a href="../nutrition/list.php" class="btn dashboard-btn btn-nutrition w-100 py-3">Nutrition Plans & Recipes</a>
        </div>
        <div class="col-md-4">
            <a href="../messaging/inbox.php" class="btn dashboard-btn btn-messages w-100 py-3">Messages with Doctors</a>
        </div>
        <div class="col-md-4">
            <a href="../consultation/parent/list.php" class="btn dashboard-btn btn-consultations w-100 py-3">Consultations</a>
        </div>
    </div>
</div>
