<?php
require_once __DIR__ . '/../includes/trainer_init.php';
$active = 'members';

$s = null; $weights = []; $visits = [];
if ($selected) {
    $sid = (int)$selected['id'];
    $s = member_snapshot($pdo, $selected, $today);

    $stmt = $pdo->prepare("SELECT weight, recorded_at, logged_by FROM weight_history WHERE member_id = ? ORDER BY recorded_at ASC, id ASC");
    $stmt->execute([$sid]);
    $weights = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE member_id = ? ORDER BY attendance_date DESC LIMIT 10");
    $stmt->execute([$sid]);
    $visits = $stmt->fetchAll();
}
$w_labels = array_map(fn($w) => date('M j', strtotime($w['recorded_at'])), $weights);
$w_data   = array_map(fn($w) => (float)$w['weight'], $weights);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — My Members</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dash-body">

<?php include __DIR__ . '/../includes/trainer_sidebar.php'; ?>

<div class="main">
  <div class="top-row">
    <div class="greeting">
      <h1>My Members</h1>
      <p>Review a member's progress, attendance and membership.</p>
    </div>
    <div class="avatar"><?php echo e(strtoupper(substr($trainer['full_name'], 0, 1))); ?></div>
  </div>

<?php if (!$selected): ?>

  <div class="panel"><p class="empty-text">No members are assigned to you yet. When the gym admin registers a member and assigns you as their trainer, they'll appear here.</p></div>

<?php else: ?>

  <form method="GET" class="picker">
    <label for="member">Member</label>
    <select name="member" id="member" onchange="this.form.submit()">
      <?php foreach ($members as $m): ?>
        <option value="<?php echo $m['id']; ?>" <?php echo (int)$m['id'] === (int)$selected['id'] ? 'selected' : ''; ?>><?php echo e($m['full_name']); ?> (<?php echo e($m['member_code']); ?>)</option>
      <?php endforeach; ?>
    </select>
  </form>

  <div class="cards-row">
    <div class="card"><div class="label">Membership</div><div class="badge <?php echo $state_badge[$s['membership_state']]; ?>" style="margin-top:8px;"><?php echo $state_text[$s['membership_state']]; ?></div><div class="sub" style="margin-top:8px;"><?php echo $s['expiry'] ? 'Expires ' . date('M j, Y', strtotime($s['expiry'])) : 'No membership on file'; ?></div></div>
    <div class="card"><div class="label">Attendance</div><div class="value purple"><?php echo $s['rate']; ?>%</div><div class="sub"><?php echo $s['month_days']; ?> of <?php echo $s['window_days']; ?> days this month</div></div>
    <div class="card"><div class="label">Current Weight</div><div class="value"><?php echo $s['cur_weight'] !== null ? kg($s['cur_weight']) . '<span style="font-size:14px;color:#8a8378;font-weight:600;"> kg</span>' : 'Not recorded'; ?></div><?php if ($s['change'] !== null): ?><div class="sub <?php echo $s['change'] <= 0 ? 'pos' : 'neg'; ?>"><?php echo ($s['change'] > 0 ? '+' : '') . kg($s['change']); ?> kg since start</div><?php endif; ?></div>
    <div class="card"><div class="label">BMI</div><div class="value purple"><?php echo $s['bmi'] !== null ? $s['bmi'] : '—'; ?></div><?php if ($s['bmi'] !== null): ?><div class="sub"><?php echo bmi_label($s['bmi']); ?></div><?php endif; ?></div>
  </div>

  <div class="two-col">
    <div class="panel">
      <h3>Weight Trend</h3>
      <?php if (count($w_data) > 1): ?>
        <div class="chart-box"><canvas id="weightChart"></canvas></div>
      <?php else: ?>
        <p class="empty-text">Not enough data yet — a trend appears once there are two or more weight entries.</p>
      <?php endif; ?>
    </div>
    <div class="panel">
      <h3>Member Details</h3>
      <table class="att-table wrap">
        <tbody>
          <tr><td style="width:42%;color:#8a8378;">Member ID</td><td><?php echo e($selected['member_code']); ?></td></tr>
          <tr><td style="color:#8a8378;">Phone</td><td><?php echo e($selected['phone']); ?></td></tr>
          <tr><td style="color:#8a8378;">Height</td><td><?php echo $selected['height_cm'] ? kg($selected['height_cm']) . ' cm' : '—'; ?></td></tr>
          <tr><td style="color:#8a8378;">Joined</td><td><?php echo $selected['join_date'] ? date('M j, Y', strtotime($selected['join_date'])) : '—'; ?></td></tr>
          <tr><td style="color:#8a8378;">Plan</td><td><?php echo $s['plan'] ? e($s['plan']) : '—'; ?></td></tr>
          <tr><td style="color:#8a8378;">Last visit</td><td><?php echo $s['last_visit'] ? date('M j, Y', strtotime($s['last_visit'])) : 'No visits yet'; ?></td></tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="panel">
    <h3>Weight History</h3>
    <?php if (count($weights) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Date</th><th>Weight</th><th>BMI</th><th>Source</th></tr></thead>
      <tbody>
        <?php foreach (array_reverse($weights) as $w): $b = bmi_value($w['weight'], $selected['height_cm']); ?>
        <tr>
          <td><?php echo date('M j, Y', strtotime($w['recorded_at'])); ?></td>
          <td><?php echo kg($w['weight']); ?> kg</td>
          <td><?php echo $b !== null ? $b : '—'; ?></td>
          <td><span class="src-tag <?php echo $w['logged_by'] === 'member' ? 'self' : 'staff'; ?>"><?php echo $w['logged_by'] === 'member' ? 'Self-reported' : 'Staff-recorded'; ?></span></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p class="empty-text">No weight has been recorded for this member yet.</p>
    <?php endif; ?>
  </div>

  <div class="note-box" style="margin-bottom:22px;">Weight changes may be influenced by factors such as illness, diet, or other personal circumstances and may not be directly related to gym attendance.</div>

  <div class="panel">
    <h3>Recent Attendance</h3>
    <?php if (count($visits) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Date</th><th>Check In</th><th>Check Out</th></tr></thead>
      <tbody>
        <?php foreach ($visits as $v): ?>
        <tr>
          <td><?php echo date('M j, Y', strtotime($v['attendance_date'])); ?></td>
          <td><?php echo date('g:i A', strtotime($v['check_in'])); ?></td>
          <td><?php echo $v['check_out'] ? date('g:i A', strtotime($v['check_out'])) : '—'; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p class="empty-text">This member hasn't checked in yet.</p>
    <?php endif; ?>
  </div>

<?php endif; ?>

</div>

<?php if ($selected && count($w_data) > 1): ?>
<script>
new Chart(document.getElementById('weightChart'), {
  type: 'line',
  data: { labels: <?php echo json_encode($w_labels); ?>, datasets: [{ data: <?php echo json_encode($w_data); ?>, borderColor: '#7c3aed', backgroundColor: 'rgba(124,58,237,0.10)', tension: 0.3, fill: true, pointRadius: 5, pointBackgroundColor: '#7c3aed', pointBorderColor: '#fff', pointBorderWidth: 2 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { ticks: { font: { size: 11 } }, grid: { color: '#f0ece4' } }, x: { ticks: { font: { size: 11 } }, grid: { display: false } } } }
});
</script>
<?php endif; ?>

</body>
</html>