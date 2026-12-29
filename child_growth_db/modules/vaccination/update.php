<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $child_id = $_POST['child_id'] ?? null;
    $vaccination_name = $_POST['vaccination_name'] ?? '';
    $status = !empty($_POST['status']) ? $_POST['status'] : null;
    $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;

    $stmt = $conn->prepare("UPDATE vaccination_record vr
                            JOIN child c ON vr.child_id = c.id
                            SET vr.status=:status, vr.due_date=:due
                            WHERE vr.child_id=:cid AND vr.vaccination_name=:vname AND c.parent_id=:pid");
    $stmt->execute([
        ':status'=>$status,
        ':due'=>$due_date,
        ':cid'=>$child_id,
        ':vname'=>$vaccination_name,
        ':pid'=>$_SESSION['user_id']
    ]);

    header("Location: list_records.php?child_id=" . urlencode((string)$child_id));
    exit;
}
?>


