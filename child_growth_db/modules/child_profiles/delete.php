<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: list.php");
    exit;
}

$child_id = (int)$_GET['id'];
$parent_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id FROM child WHERE id = :child_id AND parent_id = :parent_id");
$stmt->execute([':child_id' => $child_id, ':parent_id' => $parent_id]);

if ($stmt->rowCount() === 0) {
    header("Location: list.php");
    exit;
}

$stmt = $conn->prepare("DELETE FROM child WHERE id = :child_id");
$stmt->execute([':child_id' => $child_id]);

header("Location: list.php?msg=deleted");
exit;
