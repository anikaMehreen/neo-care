<?php
session_start();
require_once(__DIR__ . '/../../configuration/child_growth_db.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$parent_id = $_SESSION['user_id'];
?>

<?php include '../../includes/header.php'; ?>

<style>
body, .container {
    background-color: #e6f4ea; 
}

.card, .table {
    border-radius: 10px;
    border-color: #c2f0c2; 
}

.card-header {
    background-color: #a8e6a3; 
    color: #004d00;
    font-weight: bold;
}

.btn-primary {
    background-color: #6fdc6f;
    border-color: #6fdc6f;
    color: #004d00;
}
.btn-primary:hover {
    background-color: #57c857;
    border-color: #57c857;
}

.btn-secondary {
    background-color: #c2f0c2;
    border-color: #b0e6b0;
    color: #004d00;
}
.btn-secondary:hover {
    background-color: #a8e6a3;
    border-color: #98d898;
    color: #004d00;
}

.btn-edit {
    background-color: #b0f0b0; 
    border-color: #a0e6a0;
    color: #004d00;
}
.btn-edit:hover {
    background-color: #98e698;
    border-color: #85d885;
    color: #004d00;
}

.btn-delete {
    background-color: #ffb3b3; 
    border-color: #ff9999;
    color: #4d0000;
}
.btn-delete:hover {
    background-color: #ff9999;
    border-color: #e68a8a;
    color: #4d0000;
}

th a {
    color: #004d00; 
    text-decoration: none;
    font-weight: bold;
    margin-left: 4px;
}

th a:hover {
    color: #002600; 
}


.table thead {
    background-color: #d4f2d4; 
    color: #004d00;
}
.table tbody tr:hover {
    background-color: #e0f6e0;
}

</style>

<div class="container mt-4">
    <h2>Your Children</h2>

    <?php
    if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
        echo '<div class="alert alert-success">Child deleted successfully.</div>';
    }

    $stmt = $conn->prepare("SELECT * FROM child WHERE parent_id = :parent_id ORDER BY first_name, last_name");
    $stmt->execute([':parent_id' => $parent_id]);
    $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <a href="../dashboard/parent_dashboard.php" class="btn btn-secondary mb-3">← Back to Dashboard</a>
    <a href="add.php" class="btn btn-primary mb-3">Add New Child</a>

    <?php if (count($children) === 0): ?>
        <div class="alert alert-info">No children found. Please add a child.</div>
    <?php else: ?>
        <table class="table table-bordered table-striped">
            <thead class="table-light">
                <tr>
                    <th>Name</th>
                    <th>Gender</th>
                    <th>Date of Birth</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($children as $child): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars(trim($child['first_name'] . ' ' . ($child['middle_name'] ?: '') . ' ' . $child['last_name'])) ?>
                        </td>
                        <td><?= htmlspecialchars(ucfirst($child['gender'])) ?></td>
                        <td><?= htmlspecialchars($child['date_of_birth']) ?></td>
                        <td>
                            <a href="edit.php?id=<?= $child['id'] ?>" class="btn btn-sm btn-edit">Edit</a>
                            <a href="delete.php?id=<?= $child['id'] ?>" class="btn btn-sm btn-delete" onclick="return confirm('Are you sure you want to delete this child?');">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
