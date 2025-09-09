<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];
$id = $_GET['id'] ?? null;
$child_id = $_GET['child_id'] ?? null; 

if (!$id) {
    $redirect_url = "list.php" . ($child_id ? "?child_id=" . $child_id : "");
    header("Location: " . $redirect_url);
    exit;
}

$stmt = $conn->prepare("
    SELECT gr.id, gr.child_id
    FROM growth_record gr
    JOIN child c ON gr.child_id = c.id
    WHERE gr.id = :id AND c.parent_id = :parent_id
");
$stmt->execute([':id' => $id, ':parent_id' => $parent_id]);
$record = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$record) {
    $redirect_url = "list.php" . ($child_id ? "?child_id=" . $child_id : "");
    header("Location: " . $redirect_url);
    exit;
}

if (!$child_id) {
    $child_id = $record['child_id'];
}

$stmt = $conn->prepare("DELETE FROM growth_record WHERE id = :id");
$stmt->execute([':id' => $id]);

header("Location: list.php?child_id=" . $child_id . "&deleted=1");
exit;