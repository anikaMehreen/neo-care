<?php
require_once __DIR__ . "/../../../configuration/child_growth_db.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'doctor') {
    die("Unauthorized: Doctor login required.");
}

function checkDoctorAssigned($conn, $doctor_id, $child_id) {
    $stmt = $conn->prepare("SELECT 1 FROM assigned_to WHERE doctor_id = :doc AND child_id = :child");
    $stmt->execute([':doc' => $doctor_id, ':child' => $child_id]);
    return $stmt->fetchColumn() ? true : false;
}

function get_assigned_children(PDO $conn, int $doctor_id): array {
    $stmt = $conn->prepare("
        SELECT c.id, c.first_name, c.middle_name, c.last_name, c.date_of_birth
        FROM child c
        INNER JOIN assigned_to a ON c.id = a.child_id
        WHERE a.doctor_id = :doctor_id
        ORDER BY c.first_name, c.last_name
    ");
    $stmt->execute([':doctor_id' => $doctor_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

