<?php
require_once __DIR__ . '/../includes/trainer_init.php';
$active = 'dashboard';

$rows = []; $checked_in = 0; $need_workout = 0; $need_diet = 0; $alerts = [];
foreach ($members as $m) {
    $s = member_snapshot($pdo, $m, $today);
    $rows[] = ['m' => $m, 's' => $s];
    $id = (int)$m['id']; $name = $m['full_name'];

    if ($s['checked_in_today']) $checked_in++;
    if ($s['workout_days'] === 0) { $need_workout++; $alerts[] = [$name, 'has no workout plan yet', "workout_plans.php?member=$id", 'Set up']; }
    if (!$s['has_diet'])          { $need_diet++;    $alerts[] = [$name, 'has no diet plan yet', "diet_plans.php?member=$id", 'Set up']; }
    if ($s['membership_state'] === 'expiring')  $alerts[] = [$name, 'membership expires in ' . $s['days_left'] . ' day' . ($s['days_left'] === 1 ? '' : 's'), "members.php?member=$id", 'View'];
    if (in_array($s['membership_state'], ['expired', 'cancelled'], true)) $alerts[] = [$name, 'membership is ' . $s['membership_state'], "members.php?member=$id", 'View'];
    if ($s['last_feedback'] === null)                                          $alerts[] = [$name, "hasn't received any feedback yet", "feedback.php?member=$id", 'Write'];
    elseif ($s['last_feedback'] < date('Y-m-d', strtotime('-14 days')))        $alerts[] = [$name, 'last feedback was over 2 weeks ago', "feedback.php?member=$id", 'Write'];
}

// Check-ins per weekday this week across all of this trainer's members
$week = [0, 0, 0, 0, 0, 0, 0];
if ($members) {
    $ids = array_column($members, 'id');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $ws  = date('Y-m-d', strtotime('monday this week'));
    $we  = date('Y-m-d', strtotime($ws . ' +6 days'));
    $stmt = $pdo->prepare("SELECT WEEKDAY(attendance_date) wd, COUNT(*) c FROM attendance WHERE member_id IN ($in) AND attendance_date BETWEEN ? AND ? GROUP BY wd");
    $stmt->execute(array_merge($ids, [$ws, $we]));
    foreach ($stmt->fetchAll() as $r) { $wd = (int)$r['wd']; if ($wd >= 0 && $wd < 7) $week[$wd] = (int)$r['c']; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Trainer Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dash-body">

<?php include __DIR__ . '/../includes/trainer_sidebar.php'; ?>

<div class="main">
  <div class="top-row">
    <div class="greeting">
      <h1>Welcome back, <?php echo e($trainer['full_name']); ?></h1>
      <p><?php echo date("l, F j, Y"); ?> — here's how your members are doing.</p>
    </div>
    <div class="avatar"><?php echo e(strtoupper(substr($trainer['full_name'], 0, 1))); ?></div>
  </div>

  <div class="cards-row">
    <div class="card"><div class="label">Assigned Members</div><div class="value"><?php echo count($members); ?></div><div class="sub"><?php echo e($trainer['specialization']); ?></div></div>
    <div class="card"><div class="label">Checked In Today</div><div class="value purple"><?php echo $checked_in; ?></div><div class="sub">of <?php echo count($members); ?> members</div></div>
    <div class="card"><div class="label">Need Workout Plan</div><div class="value" style="color:<?php echo $need_workout ? '#92400e' : '#166534'; ?>;"><?php echo $need_workout; ?></div></div>
    <div class="card"><div class="label">Need Diet Plan</div><div class="value" style="color:<?php echo $need_diet ? '#92400e' : '#166534'; ?>;"><?php echo $need_diet; ?></div></div>
  </div>

<?php if (count($members) === 0): ?>

  <div class="panel"><p class="empty-text">No members are assigned to you yet. When the gym admin registers a member and assigns you as their trainer, they'll appear here.</p></div>

<?php else: ?>

  <div class="two-col">
    <div class="panel">
      <h3>Check-ins This Week — Your Members</h3>
      <div class="chart-box" style="height:210px;"><canvas id="weekChart"></canvas></div>
    </div>
    <div class="panel">
      <h3>Needs Attention</h3>
      <?php if (count($alerts) > 0): ?>
        <div class="attn-list">
          <?php foreach (array_slice($alerts, 0, 7) as $a): ?>
          <div class="attn-item"><span><strong><?php echo e($a[0]); ?></strong> <?php echo e($a[1]); ?></span><a href="<?php echo e($a[2]); ?>"><?php echo e($a[3]); ?> &rarr;</a></div>
          <?php endforeach; ?>
        </div>
        <?php if (count($alerts) > 7): ?><p class="hint" style="margin-top:10px;">+ <?php echo count($alerts) - 7; ?> more</p><?php endif; ?>
      <?php else: ?>
        <p class="empty-text">All caught up — every member has a plan, recent feedback and an active membership.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="panel">
    <h3>Your Members</h3>
    <table class="att-table wrap">
      <thead><tr><th>Member</th><th>Membership</th><th>Attendance</th><th>Weight</th><th>Workout</th><th>Diet</th><th>Last Feedback</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): $m = $r['m']; $s = $r['s']; ?>
        <tr>
          <td><a class="name-link" href="members.php?member=<?php echo $m['id']; ?>"><?php echo e($m['full_name']); ?></a><div class="cell-sub"><?php echo e($m['member_code']); ?></div></td>
          <td><span class="badge <?php echo $state_badge[$s['membership_state']]; ?>"><?php echo $state_text[$s['membership_state']]; ?></span></td>
          <td><?php echo $s['rate']; ?>%<div class="cell-sub"><?php echo $s['month_days']; ?> days this month</div></td>
          <td>
            <?php if ($s['cur_weight'] !== null): ?>
              <?php echo kg($s['cur_weight']); ?> kg
              <?php if ($s['change'] !== null): ?><div class="cell-sub <?php echo $s['change'] <= 0 ? 'pos' : 'neg'; ?>"><?php echo ($s['change'] > 0 ? '+' : '') . kg($s['change']); ?> kg overall</div><?php endif; ?>
            <?php else: ?>Not recorded<?php endif; ?>
          </td>
          <td><?php echo $s['workout_days'] > 0 ? '<span class="badge done">' . $s['workout_days'] . ' day' . ($s['workout_days'] === 1 ? '' : 's') . '</span>' : '<span class="badge pending">Not set</span>'; ?></td>
          <td><?php echo $s['has_diet'] ? '<span class="badge done">Set</span>' : '<span class="badge pending">Not set</span>'; ?></td>
          <td><?php echo $s['last_feedback'] ? date('M j, Y', strtotime($s['last_feedback'])) : 'None yet'; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

<?php endif; ?>

</div>

<?php if (count($members) > 0): ?>
<script>
new Chart(document.getElementById('weekChart'), {
  type: 'bar',
  data: { labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'], datasets: [{ data: <?php echo json_encode($week); ?>, backgroundColor: '#7c3aed', borderRadius: 6, maxBarThickness: 34 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } }, x: { grid: { display: false }, ticks: { font: { size: 12 } } } } }
});
</script>
<?php endif; ?>

</body>
</html>