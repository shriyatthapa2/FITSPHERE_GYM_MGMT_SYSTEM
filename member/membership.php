<?php
require_once __DIR__ . '/../includes/member_init.php';
$active = 'membership';

$stmt = $pdo->prepare("SELECT * FROM memberships WHERE member_id = ? ORDER BY start_date DESC, id DESC");
$stmt->execute([$member_id]);
$history = $stmt->fetchAll();

$state_text = ['active' => 'Active', 'expiring' => 'Expiring Soon', 'expired' => 'Expired', 'cancelled' => 'Cancelled'];
$state_badge = ['active' => 'done', 'expiring' => 'expiring', 'expired' => 'expired', 'cancelled' => 'expired'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Membership</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dash-body">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">
  <div class="top-row">
    <div class="greeting">
      <h1>Membership</h1>
      <p>Your current plan and membership history.</p>
    </div>
    <div class="avatar"><?php echo e(strtoupper(substr($member['full_name'], 0, 1))); ?></div>
  </div>

  <?php if ($membership_notice): ?><div class="alert-msg <?php echo $membership_notice[0]; ?>"><?php echo e($membership_notice[1]); ?></div><?php endif; ?>

  <div class="mem-hero">
    <?php if ($membership): ?>
      <div class="mem-hero-top">
        <div>
          <div class="mem-plan-name"><?php echo e($membership['plan_name']); ?> Membership</div>
          <div class="mem-plan-sub">Member ID: <?php echo e($member['member_code']); ?></div>
        </div>
        <span class="badge <?php echo $state_badge[$membership_state]; ?>"><?php echo $state_text[$membership_state]; ?></span>
      </div>
      <div class="mem-detail-grid">
        <div><div class="lbl">Start Date</div><div class="val"><?php echo date('M j, Y', strtotime($membership['start_date'])); ?></div></div>
        <div><div class="lbl">Expiry Date</div><div class="val"><?php echo date('M j, Y', strtotime($membership['expiry_date'])); ?></div></div>
        <div><div class="lbl">Days Remaining</div><div class="val"><?php echo $membership_ok ? $days_remaining . ' day' . ($days_remaining === 1 ? '' : 's') : '—'; ?></div></div>
        <div><div class="lbl">Your Trainer</div><div class="val"><?php echo $member['trainer_name'] ? e($member['trainer_name']) : 'Not assigned'; ?></div></div>
      </div>
    <?php else: ?>
      <p class="empty-text">No membership is on file for you yet. Please contact the front desk to set one up.</p>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h3>Membership History</h3>
    <?php if (count($history) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Plan</th><th>Start Date</th><th>End Date</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($history as $h): $label = membership_label($h, $today); ?>
        <tr>
          <td><?php echo e($h['plan_name']); ?></td>
          <td><?php echo date('M j, Y', strtotime($h['start_date'])); ?></td>
          <td><?php echo date('M j, Y', strtotime($h['expiry_date'])); ?></td>
          <td><span class="badge <?php echo $label === 'Active' ? 'done' : ($label === 'Renewed' ? 'neutral' : 'expired'); ?>"><?php echo $label; ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p class="empty-text">No membership history yet.</p>
    <?php endif; ?>
  </div>

</div>
</body>
</html>