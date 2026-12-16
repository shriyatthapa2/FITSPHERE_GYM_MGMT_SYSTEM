<?php
require_once __DIR__ . '/../includes/member_init.php';
$active = 'equipment';

$equipment = $pdo->query("SELECT * FROM equipment ORDER BY (status = 'Available') DESC, equipment_name")->fetchAll();
$available = 0; $maintenance = 0;
foreach ($equipment as $eq) { if ($eq['status'] === 'Available') $available++; else $maintenance++; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Equipment</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dash-body">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">
  <div class="top-row">
    <div class="greeting">
      <h1>Equipment</h1>
      <p>Check what's available before you head to the gym floor.</p>
    </div>
    <div class="avatar"><?php echo e(strtoupper(substr($member['full_name'], 0, 1))); ?></div>
  </div>

  <div class="cards-row" style="grid-template-columns:repeat(2,1fr);">
    <div class="card"><div class="label">Available</div><div class="value" style="color:#166534;"><?php echo $available; ?></div></div>
    <div class="card"><div class="label">Under Maintenance</div><div class="value" style="color:#92400e;"><?php echo $maintenance; ?></div></div>
  </div>

  <?php if ($maintenance > 0): ?>
    <div class="alert-msg alert-warn">Some equipment is under maintenance. If your usual equipment isn't available, ask your trainer for an alternative exercise.</div>
  <?php endif; ?>

  <div class="panel">
    <h3>Equipment List</h3>
    <?php if (count($equipment) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Equipment</th><th>Category</th><th>Quantity</th><th>Availability</th></tr></thead>
      <tbody>
        <?php foreach ($equipment as $eq): $ok = $eq['status'] === 'Available'; ?>
        <tr>
          <td><?php echo e($eq['equipment_name']); ?></td>
          <td><?php echo e($eq['category']); ?></td>
          <td><?php echo (int)$eq['quantity']; ?></td>
          <td><span class="badge <?php echo $ok ? 'done' : 'pending'; ?>"><?php echo $ok ? 'Available' : 'Under Maintenance'; ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p class="empty-text">No equipment has been listed yet.</p>
    <?php endif; ?>
  </div>

</div>
</body>
</html>