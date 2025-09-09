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
    SELECT sl.id 
    FROM symptom_log sl
    JOIN child c ON sl.child_id = c.id
    WHERE sl.id = :id AND c.parent_id = :parent_id
");
$stmt->execute([':id' => $id, ':parent_id' => $parent_id]);
$symptom = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$symptom) {
    header("Location: list_symptom.php");
    exit;
}

$stmt = $conn->prepare("DELETE FROM symptom_log WHERE id = :id");
$stmt->execute([':id' => $id]);

header("Location: list_symptom.php?msg=deleted");
exit;