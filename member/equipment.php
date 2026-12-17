<?php
require_once __DIR__ . '/../includes/member_init.php';

$active = 'equipment';

$equipment = $pdo->query(
    "SELECT * FROM equipment
     ORDER BY (status = 'Available') DESC, category, equipment_name"
)->fetchAll();

$total = 0;
$available = 0;
$maintenance = 0;

foreach ($equipment as $eq) {
    $qty = (int)$eq['quantity'];

    $total += $qty;

    if ($eq['status'] === 'Available') {
        $available += $qty;
    } else {
        $maintenance += $qty;
    }
}

$grouped_equipment = [];

foreach ($equipment as $eq) {
    $grouped_equipment[$eq['category']][] = $eq;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FitSphere — Equipment</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dash-body equipment-member-page">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">

    <div class="top-row">
        <div class="greeting">
            <h1>Equipment</h1>
            <p>Check what's available before you head to the gym floor.</p>
        </div>

        <div class="avatar">
            <?php echo e(strtoupper(substr($member['full_name'], 0, 1))); ?>
        </div>
    </div>

    <div class="cards-row equipment-summary member-equipment-summary">

        <div class="card">
            <div class="label">Total Equipment Units</div>
            <div class="value"><?php echo $total; ?></div>
        </div>

        <div class="card">
            <div class="label">Available Units</div>
            <div class="value" style="color:#166534;">
                <?php echo $available; ?>
            </div>
        </div>

        <div class="card">
            <div class="label">Under Maintenance</div>
            <div class="value" style="color:#92400e;">
                <?php echo $maintenance; ?>
            </div>
        </div>

    </div>

    <?php if ($maintenance > 0): ?>

        <div class="alert-msg alert-warn">
            Some equipment is under maintenance. If your usual equipment isn't available, ask your trainer for an alternative exercise.
        </div>

    <?php endif; ?>

    <div class="panel equipment-member-panel">

        <h3>Available Gym Equipment</h3>

        <?php if (count($equipment) > 0): ?>

            <?php foreach ($grouped_equipment as $category => $items): ?>

                <div class="member-equipment-category">

                    <h4><?php echo e($category); ?></h4>

                    <div class="equipment-table-wrap">

                        <table class="att-table">
                            <thead>
                                <tr>
                                    <th>Equipment</th>
                                    <th>Quantity</th>
                                    <th>Availability</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($items as $eq): ?>

                                    <?php $ok = $eq['status'] === 'Available'; ?>

                                    <tr>
                                        <td><?php echo e($eq['equipment_name']); ?></td>

                                        <td><?php echo (int)$eq['quantity']; ?></td>

                                        <td>
                                            <span class="badge <?php echo $ok ? 'done' : 'pending'; ?>">
                                                <?php echo $ok ? 'Available' : 'Under Maintenance'; ?>
                                            </span>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>

                            </tbody>
                        </table>

                    </div>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty-text">
                No equipment has been listed yet. Please check again later.
            </p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>