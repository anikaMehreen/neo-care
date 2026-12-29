<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$id = $_GET['id'] ?? null;
if ($id) {
    $stmt = $conn->prepare("
        DELETE tl FROM toilet_log tl
        JOIN child c ON tl.child_id = c.id
        WHERE tl.id = :id AND c.parent_id = :parent_id
    ");
    $stmt->execute([':id' => $id, ':parent_id' => $_SESSION['user_id']]);
}
header("Location: list.php");
exit;
