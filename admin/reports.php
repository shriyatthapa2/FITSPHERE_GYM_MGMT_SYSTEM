<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$total_members  = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$days_elapsed   = (int)date('j');
$month_checkins = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE MONTH(attendance_date)=MONTH(CURDATE()) AND YEAR(attendance_date)=YEAR(CURDATE())")->fetchColumn();
$attendance_rate = $total_members > 0 ? min(100, round(($month_checkins / ($total_members * $days_elapsed)) * 100)) : 0;
$active_memberships = (int)$pdo->query("SELECT COUNT(*) FROM memberships WHERE status='Active' AND expiry_date >= CURDATE()")->fetchColumn();
$new_this_month = (int)$pdo->query("SELECT COUNT(*) FROM members WHERE MONTH(join_date)=MONTH(CURDATE()) AND YEAR(join_date)=YEAR(CURDATE())")->fetchColumn();

// Member growth — cumulative members at the end of each of the last 6 months
$growth_labels = []; $growth_data = [];
$stmt = $pdo->prepare("SELECT COUNT(*) FROM members WHERE join_date <= ?");
for ($i = 5; $i >= 0; $i--) {
    $first = $i === 0 ? strtotime('first day of this month') : strtotime("first day of -$i month");
    $growth_labels[] = date('M', $first);
    $stmt->execute([date('Y-m-t', $first)]);
    $growth_data[] = (int)$stmt->fetchColumn();
}

// Attendance — check-ins per day for the last 7 days
$map = [];
foreach ($pdo->query("SELECT attendance_date d, COUNT(*) c FROM attendance WHERE attendance_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY attendance_date") as $r) {
    $map[$r['d']] = (int)$r['c'];
}
$att_labels = []; $att_data = [];
for ($i = 6; $i >= 0; $i--) {
    $ts = strtotime("-$i days");
    $att_labels[] = date('D j', $ts);
    $att_data[] = $map[date('Y-m-d', $ts)] ?? 0;
}

// Attendance report per member (this month)
$attendance_report = $pdo->query("
    SELECT m.full_name, t.full_name AS trainer_name,
        (SELECT COUNT(*) FROM attendance a WHERE a.member_id = m.id AND MONTH(a.attendance_date)=MONTH(CURDATE()) AND YEAR(a.attendance_date)=YEAR(CURDATE())) AS days_attended,
        (SELECT MAX(a2.attendance_date) FROM attendance a2 WHERE a2.member_id = m.id) AS last_visit
    FROM members m LEFT JOIN trainers t ON t.id = m.trainer_id
    ORDER BY days_attended DESC, m.full_name
")->fetchAll();

// Progress report per member
$progress_report = $pdo->query("
    SELECT m.full_name, m.height_cm, t.full_name AS trainer_name,
        (SELECT w.weight FROM weight_history w WHERE w.member_id = m.id ORDER BY w.recorded_at ASC, w.id ASC LIMIT 1) AS start_w,
        (SELECT w.weight FROM weight_history w WHERE w.member_id = m.id ORDER BY w.recorded_at DESC, w.id DESC LIMIT 1) AS cur_w
    FROM members m LEFT JOIN trainers t ON t.id = m.trainer_id
    ORDER BY m.full_name
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Reports</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="dash-body">

<div class="sidebar">
  <div class="sidebar-logo-wrap">
    <div class="logo-mark">
      <span class="bar bar-1"></span><span class="bar bar-2"></span>
      <div class="logo-box">FS</div>
      <span class="bar bar-3"></span><span class="bar bar-4"></span>
      <span class="brand-word">FITSPHERE</span>
    </div>
    <div class="brand-underline"></div>
  </div>

  <a href="dashboard.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
    Dashboard
  </a>
  <a href="register_trainer.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="7" r="4"/><path d="M5 21a7 7 0 0 1 14 0"/></svg>
    Manage Trainers
  </a>
  <a href="register_member.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    Manage Members
  </a>
  <a href="manage_memberships.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7H4"/><path d="M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/><rect x="3" y="7" width="18" height="13" rx="2"/></svg>
    Memberships
  </a>
  <a href="equipment.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 4v16"></path><path d="M18 4v16"></path><path d="M3 8v8"></path><path d="M21 8v8"></path><path d="M6 12h12"></path><path d="M3 10h3"></path><path d="M18 10h3"></path><path d="M3 14h3"></path><path d="M18 14h3"></path></svg>
    Equipment
  </a>
  <a href="reports.php" class="nav-item active">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 17l6-6 4 4 8-9"/></svg>
    Reports
  </a>

  <a href="../auth/logout.php" class="logout-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
    Logout
  </a>
</div>

<div class="main">
  <div class="top-row">
    <div class="greeting">
      <h1>Reports</h1>
      <p>Attendance and progress reports across all members.</p>
    </div>
    <div class="avatar">A</div>
  </div>

  <div class="cards-row">
    <div class="card"><div class="label">Total Members</div><div class="value"><?php echo $total_members; ?></div></div>
    <div class="card"><div class="label">Avg. Attendance Rate</div><div class="value purple"><?php echo $attendance_rate; ?>%</div><div class="sub">This month</div></div>
    <div class="card"><div class="label">Active Memberships</div><div class="value"><?php echo $active_memberships; ?></div></div>
    <div class="card"><div class="label">New Members</div><div class="value">+<?php echo $new_this_month; ?></div><div class="sub">This month</div></div>
  </div>

  <div class="two-equal">
    <div class="panel">
      <h3>Member Growth</h3>
      <div class="rp-chart-wrap"><canvas id="growthChart"></canvas></div>
    </div>
    <div class="panel">
      <h3>Check-ins — Last 7 Days</h3>
      <div class="rp-chart-wrap"><canvas id="attendanceChart"></canvas></div>
    </div>
  </div>

  <div class="panel">
    <h3>Attendance Report — This Month</h3>
    <?php if (count($attendance_report) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Member</th><th>Trainer</th><th>Days Attended</th><th>Attendance</th><th>Last Visit</th></tr></thead>
      <tbody>
        <?php foreach ($attendance_report as $r): $pct = round(($r['days_attended'] / $days_elapsed) * 100); ?>
        <tr>
          <td><?php echo htmlspecialchars($r['full_name']); ?></td>
          <td><?php echo $r['trainer_name'] ? htmlspecialchars($r['trainer_name']) : 'Unassigned'; ?></td>
          <td><?php echo (int)$r['days_attended']; ?> / <?php echo $days_elapsed; ?></td>
          <td><?php echo $pct; ?>%</td>
          <td><?php echo $r['last_visit'] ? date('M j, Y', strtotime($r['last_visit'])) : 'No visits yet'; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p style="font-size:14px;color:#8a8378;">No members yet.</p>
    <?php endif; ?>
  </div>

  <div class="panel">
    <h3>Member Progress Report</h3>
    <?php if (count($progress_report) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Member</th><th>Trainer</th><th>Starting</th><th>Current</th><th>Change</th><th>BMI</th></tr></thead>
      <tbody>
        <?php foreach ($progress_report as $r):
            $change = ($r['start_w'] !== null && $r['cur_w'] !== null) ? round($r['cur_w'] - $r['start_w'], 1) : null;
            $bmi = ($r['cur_w'] !== null && $r['height_cm'] > 0) ? round($r['cur_w'] / pow($r['height_cm'] / 100, 2), 1) : null;
        ?>
        <tr>
          <td><?php echo htmlspecialchars($r['full_name']); ?></td>
          <td><?php echo $r['trainer_name'] ? htmlspecialchars($r['trainer_name']) : 'Unassigned'; ?></td>
          <td><?php echo $r['start_w'] !== null ? $r['start_w'] . ' kg' : 'No data yet'; ?></td>
          <td><?php echo $r['cur_w'] !== null ? $r['cur_w'] . ' kg' : 'No data yet'; ?></td>
          <td><?php echo $change !== null ? (($change > 0 ? '+' : '') . $change . ' kg') : '—'; ?></td>
          <td><?php echo $bmi ?? '—'; ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p style="font-size:14px;color:#8a8378;">No members yet.</p>
    <?php endif; ?>
  </div>

</div>

<script>
new Chart(document.getElementById('growthChart'), {
  type: 'line',
  data: { labels: <?php echo json_encode($growth_labels); ?>, datasets: [{ data: <?php echo json_encode($growth_data); ?>, borderColor: '#7c3aed', backgroundColor: 'rgba(124,58,237,0.08)', tension: 0.3, fill: true, pointRadius: 4, pointBackgroundColor: '#7c3aed' }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } }, x: { ticks: { font: { size: 11 } } } } }
});
new Chart(document.getElementById('attendanceChart'), {
  type: 'bar',
  data: { labels: <?php echo json_encode($att_labels); ?>, datasets: [{ data: <?php echo json_encode($att_data); ?>, backgroundColor: '#7c3aed', borderRadius: 6, maxBarThickness: 32 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0, font: { size: 11 } } }, x: { ticks: { font: { size: 11 } } } } }
});
</script>

</body>
</html>