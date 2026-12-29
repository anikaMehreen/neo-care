<?php
session_start();
require_once '../../configuration/child_growth_db.php';
require_once '../../includes/header.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'parent') {
    header("Location: ../auth/login.php");
    exit;
}

$search = trim($_GET['search'] ?? '');
$searchQuery = '';
$params = [];

if ($search) {
    $searchQuery = "WHERE np.diet_type LIKE :search";
    $params[':search'] = "%$search%";
}

$stmt = $conn->prepare("
    SELECT np.id AS plan_id, np.diet_type, np.age_range, r.name AS recipe_name, r.description, r.recommended_age
    FROM nutrition_plan np
    LEFT JOIN rec_includes ri ON np.id = ri.nutrition_plan_id
    LEFT JOIN recipe r ON ri.recipe_name = r.name
    $searchQuery
    ORDER BY np.id, r.name
");
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$colorMap = [
    'Protein-rich' => ['header' => 'bg-baby-blue', 'badge' => 'bg-baby-blue-badge'],
    'Iron-rich' => ['header' => 'bg-baby-pink', 'badge' => 'bg-baby-pink-badge'],
    'Vitamin-A rich' => ['header' => 'bg-baby-yellow', 'badge' => 'bg-baby-yellow-badge'],
    'Calcium-rich' => ['header' => 'bg-baby-green', 'badge' => 'bg-baby-green-badge'],
    'Balanced Diet' => ['header' => 'bg-baby-lavender', 'badge' => 'bg-baby-lavender-badge'],
    'High-Fiber Diet' => ['header' => 'bg-baby-orange', 'badge' => 'bg-baby-orange-badge'],
    'Healthy Fats Diet' => ['header' => 'bg-baby-peach', 'badge' => 'bg-baby-peach-badge'],
    'Bone and Tooth Health' => ['header' => 'bg-baby-cyan', 'badge' => 'bg-baby-cyan-badge'],
    'Immunity Boosting' => ['header' => 'bg-baby-mint', 'badge' => 'bg-baby-mint-badge'],
    'Energy Boosting' => ['header' => 'bg-baby-lime', 'badge' => 'bg-baby-lime-badge'],
];
?>

<div class="container mt-4">
    <h2>Nutrition Plans & Recipes</h2>
    <a href="../dashboard/parent_dashboard.php" class="btn btn-secondary mb-3">← Back to Dashboard</a>

    <form method="GET" class="mb-3 d-flex">
        <input type="text" name="search" class="form-control me-2" style="min-width: 300px;" placeholder="Search by diet type" value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <?php if (!$results): ?>
        <div class="alert alert-info">No nutrition plans found for this diet type.</div>
    <?php else: 
        $currentPlan = null;
        foreach ($results as $row):
            if ($currentPlan !== $row['plan_id']):
                if ($currentPlan !== null) echo "</ul></div>"; // close previous plan list
                $currentPlan = $row['plan_id'];
                $dietType = $row['diet_type'];
                $headerClass = $colorMap[$dietType]['header'] ?? 'bg-light';
                $badgeClass = $colorMap[$dietType]['badge'] ?? 'bg-secondary';
    ?>
    <div class="mb-3 card shadow-sm">
        <div class="card-header <?= $headerClass ?> fw-bold">
            <?= htmlspecialchars($row['diet_type']) ?> (<?= htmlspecialchars($row['age_range']) ?>)
        </div>
        <ul class="list-group list-group-flush">
    <?php
            endif;
            if ($row['recipe_name']):
    ?>
            <li class="list-group-item">
                <strong><?= htmlspecialchars($row['recipe_name']) ?></strong>
                <p class="mb-1 small"><?= nl2br(htmlspecialchars($row['description'])) ?></p>
                <span class="badge <?= $badgeClass ?> small">Recommended Age: <?= htmlspecialchars($row['recommended_age']) ?></span>
            </li>
    <?php
            endif;
        endforeach;
        echo "</ul></div>"; 
    endif;
    ?>
</div>

<style>
.card {
    border-radius: 0.75rem;
}
.list-group-item {
    border: none;
    padding: 0.5rem 1rem;
}
.card-header {
    font-size: 1rem;
    padding: 0.5rem 1rem;
}

.card-header.bg-baby-blue { background-color: #a8dadc !important; color: #333 !important; }
.card-header.bg-baby-pink { background-color: #fcbad3 !important; color: #333 !important; }
.card-header.bg-baby-yellow { background-color: #fff3b0 !important; color: #333 !important; }
.card-header.bg-baby-green { background-color: #b7e4c7 !important; color: #333 !important; }
.card-header.bg-baby-lavender { background-color: #e0bbe4 !important; color: #333 !important; }
.card-header.bg-baby-orange { background-color: #ffd8a9 !important; color: #333 !important; }
.card-header.bg-baby-peach { background-color: #ffb3a7 !important; color: #333 !important; }
.card-header.bg-baby-cyan { background-color: #a0e7e5 !important; color: #333 !important; }
.card-header.bg-baby-mint { background-color: #b9fbc0 !important; color: #333 !important; }
.card-header.bg-baby-lime { background-color: #e2f0cb !important; color: #333 !important; }

/* Matching badge colors */
.badge.bg-baby-blue-badge { background-color: #96c9d9 !important; color: #333 !important; }
.badge.bg-baby-pink-badge { background-color: #f8a9c0 !important; color: #333 !important; }
.badge.bg-baby-yellow-badge { background-color: #fff0a0 !important; color: #333 !important; }
.badge.bg-baby-green-badge { background-color: #a7d9b8 !important; color: #333 !important; }
.badge.bg-baby-lavender-badge { background-color: #d9b8e0 !important; color: #333 !important; }
.badge.bg-baby-orange-badge { background-color: #ffcca0 !important; color: #333 !important; }
.badge.bg-baby-peach-badge { background-color: #ff9f94 !important; color: #333 !important; }
.badge.bg-baby-cyan-badge { background-color: #8ee0e0 !important; color: #333 !important; }
.badge.bg-baby-mint-badge { background-color: #aef0b8 !important; color: #333 !important; }
.badge.bg-baby-lime-badge { background-color: #d9e9b0 !important; color: #333 !important; }

.badge {
    font-size: 0.75rem;
}
</style>
