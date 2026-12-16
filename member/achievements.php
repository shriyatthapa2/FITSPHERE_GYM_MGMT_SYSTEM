<?php
require_once __DIR__ . '/../includes/member_init.php';
$active = 'achievements';

// ---- Work out every "Consistent Week" this member has earned, from their real attendance ----
$stmt = $pdo->prepare("SELECT attendance_date FROM attendance WHERE member_id = ? ORDER BY attendance_date ASC");
$stmt->execute([$member_id]);
$dates = $stmt->fetchAll(PDO::FETCH_COLUMN);

$awards = []; $lastAward = null;
foreach ($dates as $d) {
    $from = date('Y-m-d', strtotime($d . ' -6 days'));
    $count = 0;
    foreach ($dates as $x) { if ($x >= $from && $x <= $d) $count++; }
    $fresh = ($lastAward === null) || ($d > date('Y-m-d', strtotime($lastAward . ' +6 days')));
    if ($count >= 4 && $fresh) { $awards[] = $d; $lastAward = $d; }
}

$stmt = $pdo->prepare("SELECT achieved_at FROM achievements WHERE member_id = ? AND achievement_name = 'Consistent Week'");
$stmt->execute([$member_id]);
$have = $stmt->fetchAll(PDO::FETCH_COLUMN);
foreach ($awards as $d) {
    if (!in_array($d, $have, true)) {
        $pdo->prepare("INSERT INTO achievements (member_id, achievement_name, description, achieved_at) VALUES (?, 'Consistent Week', 'Checked in at least 4 times within 7 days.', ?)")
            ->execute([$member_id, $d]);
    }
}

$stmt = $pdo->prepare("SELECT * FROM achievements WHERE member_id = ? ORDER BY achieved_at DESC, id DESC");
$stmt->execute([$member_id]);
$achievements = $stmt->fetchAll();

$week_from = date('Y-m-d', strtotime('-6 days'));
$stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id = ? AND attendance_date BETWEEN ? AND ?");
$stmt->execute([$member_id, $week_from, $today]);
$recent = (int)$stmt->fetchColumn();
$pct = min(100, (int)round($recent / 4 * 100));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Achievements</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dash-body">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">
  <div class="top-row">
    <div class="greeting">
      <h1>Achievements</h1>
      <p>Milestones you earn through consistent effort.</p>
    </div>
    <div class="avatar"><?php echo e(strtoupper(substr($member['full_name'], 0, 1))); ?></div>
  </div>

  <div class="cards-row" style="grid-template-columns:repeat(2,1fr);">
    <div class="card"><div class="label">Achievements Earned</div><div class="value purple"><?php echo count($achievements); ?></div></div>
    <div class="card"><div class="label">Check-ins, Last 7 Days</div><div class="value"><?php echo $recent; ?><span style="font-size:14px;color:#8a8378;font-weight:600;"> / 4 needed</span></div></div>
  </div>

  <div class="panel">
    <h3>Next Achievement — Consistent Week</h3>
    <p class="empty-text">Check in at least <strong>4 times within any 7 days</strong> to earn it.</p>
    <div class="goal-track"><div class="goal-fill" style="width:<?php echo $pct; ?>%;"></div></div>
    <p class="empty-text">
      <?php if ($recent >= 4): ?>You've hit 4 check-ins in the last 7 days — keep it up!
      <?php else: ?><?php echo 4 - $recent; ?> more check-in<?php echo (4 - $recent) === 1 ? '' : 's'; ?> within the next few days to reach it.<?php endif; ?>
    </p>
  </div>

  <div class="panel">
    <h3>Earned Achievements</h3>
    <?php if (count($achievements) > 0): ?>
      <div class="ach-grid">
        <?php foreach ($achievements as $a): ?>
        <div class="ach-tile">
          <div class="ach-icon"><svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 21h8M12 17v4M7 4h10v4a5 5 0 01-10 0V4z"/><path d="M17 5h3a2 2 0 01-2 4M7 5H4a2 2 0 002 4"/></svg></div>
          <div>
            <div class="ach-title"><?php echo e($a['achievement_name']); ?></div>
            <div class="ach-desc"><?php echo e($a['description']); ?></div>
            <div class="ach-date">Earned <?php echo date('M j, Y', strtotime($a['achieved_at'])); ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="empty-text">No achievements yet. Check in on 4 different days within a week to earn your first one.</p>
    <?php endif; ?>
  </div>

</div>
</body>
</html>