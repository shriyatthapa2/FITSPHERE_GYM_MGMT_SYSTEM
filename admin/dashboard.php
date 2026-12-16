<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$total_members      = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$total_trainers      = (int)$pdo->query("SELECT COUNT(*) FROM trainers")->fetchColumn();
$active_memberships  = (int)$pdo->query("SELECT COUNT(*) FROM memberships WHERE status='Active' AND expiry_date >= CURDATE()")->fetchColumn();
$checked_in_today    = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = CURDATE()")->fetchColumn();

$plan_counts = ['Basic'=>0,'Standard'=>0,'Premium'=>0];
$stmt = $pdo->query("SELECT plan_name, COUNT(*) c FROM memberships WHERE status='Active' AND expiry_date >= CURDATE() GROUP BY plan_name");
while ($r = $stmt->fetch()) { if (isset($plan_counts[$r['plan_name']])) $plan_counts[$r['plan_name']] = (int)$r['c']; }
$plan_total = array_sum($plan_counts);

$weekly_attendance = [0,0,0,0,0,0,0];
$stmt = $pdo->query("SELECT WEEKDAY(attendance_date) wd, COUNT(*) c FROM attendance WHERE WEEK(attendance_date,1)=WEEK(CURDATE(),1) AND YEAR(attendance_date)=YEAR(CURDATE()) GROUP BY wd");
while ($r = $stmt->fetch()) { $idx=(int)$r['wd']; if($idx>=0&&$idx<7) $weekly_attendance[$idx]=(int)$r['c']; }

$equip_available   = (int)$pdo->query("SELECT COUNT(*) FROM equipment WHERE status='Available'")->fetchColumn();
$equip_maintenance = (int)$pdo->query("SELECT COUNT(*) FROM equipment WHERE status='Under Maintenance'")->fetchColumn();

$recent = $pdo->query("SELECT m.full_name, mem.plan_name, m.join_date, mem.status FROM members m LEFT JOIN memberships mem ON mem.member_id=m.id ORDER BY m.join_date DESC LIMIT 5")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Admin Dashboard</title>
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

  <a href="dashboard.php" class="nav-item active">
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
  <a href="reports.php" class="nav-item">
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
      <h1>Welcome, Admin</h1>
      <p><?php echo date("l, F j, Y"); ?> — here's your gym overview.</p>
    </div>
    <div class="avatar">A</div>
  </div>

  <div class="cards-row">
    <div class="card"><div class="label">Total Members</div><div class="value"><?php echo $total_members; ?></div></div>
    <div class="card"><div class="label">Total Trainers</div><div class="value"><?php echo $total_trainers; ?></div></div>
    <div class="card"><div class="label">Active Memberships</div><div class="value purple"><?php echo $active_memberships; ?></div></div>
    <div class="card"><div class="label">Checked In Today</div><div class="value"><?php echo $checked_in_today; ?></div></div>
  </div>

  <div class="ad-charts-row">
    <div class="ad-chart-panel">
      <h3>Membership Distribution</h3>
      <?php if ($plan_total > 0): ?>
        <div class="ad-donut-wrap">
          <canvas id="membershipDonut"></canvas>
          <div class="ad-legend">
            <div class="ad-legend-item"><span class="ad-legend-dot premium"></span>Premium<span class="ad-legend-value"><?php echo $plan_counts['Premium']; ?></span></div>
            <div class="ad-legend-item"><span class="ad-legend-dot standard"></span>Standard<span class="ad-legend-value"><?php echo $plan_counts['Standard']; ?></span></div>
            <div class="ad-legend-item"><span class="ad-legend-dot basic"></span>Basic<span class="ad-legend-value"><?php echo $plan_counts['Basic']; ?></span></div>
          </div>
        </div>
      <?php else: ?>
        <p style="font-size:14px;color:#8a8378;padding-top:30px;text-align:center;">No active memberships yet.</p>
      <?php endif; ?>
    </div>

    <div class="ad-chart-panel">
      <h3>Attendance Trend — This Week</h3>
      <div class="attendance-chart-wrap"><canvas id="attendanceBar"></canvas></div>
    </div>
  </div>

  <div class="ad-equipment-panel">
    <h3>Equipment Status</h3>
    <div class="ad-equip-row">
      <div class="ad-equip-stat available"><div class="num"><?php echo $equip_available; ?></div><div class="lbl">Available</div></div>
      <div class="ad-equip-stat maintenance"><div class="num"><?php echo $equip_maintenance; ?></div><div class="lbl">Maintenance</div></div>
    </div>
  </div>
</div>

<script>
<?php if ($plan_total > 0): ?>
new Chart(document.getElementById('membershipDonut'), {
  type: 'doughnut',
  data: { labels: ['Premium','Standard','Basic'], datasets: [{ data: [<?php echo $plan_counts['Premium']; ?>,<?php echo $plan_counts['Standard']; ?>,<?php echo $plan_counts['Basic']; ?>], backgroundColor: ['#7c3aed','#c4b5fd','#e8ded0'], borderWidth: 0 }] },
  options: { responsive: true, maintainAspectRatio: false, cutout: '70%', plugins: { legend: { display: false } } }
});
<?php endif; ?>

new Chart(document.getElementById('attendanceBar'), {
  type: 'bar',
  data: { labels: ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'], datasets: [{ data: <?php echo json_encode($weekly_attendance); ?>, backgroundColor: '#7c3aed', borderRadius: 6, maxBarThickness: 32 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { font: { size: 11 } } }, x: { ticks: { font: { size: 11 } } } } }
});
</script>

</body>
</html>