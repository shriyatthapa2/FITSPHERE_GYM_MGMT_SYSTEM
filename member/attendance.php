<?php
date_default_timezone_set('Asia/Kathmandu');
require_once __DIR__ . '/../includes/member_init.php';
$active = 'attendance';

$now = date('H:i:s');

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE member_id = ? AND attendance_date = ?");
$stmt->execute([$member_id, $today]);
$todayRec = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'check_in') {
        if (!$membership_ok) {
            header("Location: attendance.php?msg=blocked");
            exit();
        }
        if (!$todayRec) {
            try {
                $pdo->prepare("INSERT INTO attendance (member_id, attendance_date, check_in, status) VALUES (?, ?, ?, 'Checked In')")
                    ->execute([$member_id, $today, $now]);
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') error_log($e->getMessage());   // 23000 = already checked in today
            }
        }
        header("Location: attendance.php?msg=in");
        exit();
    }

    if ($action === 'check_out') {
        if ($todayRec && !$todayRec['check_out']) {
            $pdo->prepare("UPDATE attendance SET check_out = ?, status = 'Checked Out' WHERE id = ?")
                ->execute([$now, $todayRec['id']]);
        }
        header("Location: attendance.php?msg=out");
        exit();
    }
}

$stats = attendance_stats($pdo, $member);

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE member_id = ? ORDER BY attendance_date DESC LIMIT 30");
$stmt->execute([$member_id]);
$history = $stmt->fetchAll();

function duration_text($in, $out): string {
    $s = strtotime($out) - strtotime($in);
    if ($s <= 0) return '—';
    $h = floor($s / 3600); $m = floor(($s % 3600) / 60);
    return ($h > 0 ? $h . 'h ' : '') . $m . 'm';
}

$messages = [
    'in'      => ['alert-success', 'You are checked in. Have a great workout!'],
    'out'     => ['alert-success', 'You are checked out. See you next time!'],
    'blocked' => ['alert-error', "Check-in isn't available because your membership isn't active. Please contact the front desk."],
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Attendance</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="dash-body">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">
  <div class="top-row">
    <div class="greeting">
      <h1>Attendance</h1>
      <p>Check in when you arrive and check out when you leave.</p>
    </div>
    <div class="avatar"><?php echo e(strtoupper(substr($member['full_name'], 0, 1))); ?></div>
  </div>

  <?php if ($flash): ?><div class="alert-msg <?php echo $flash[0]; ?>"><?php echo e($flash[1]); ?></div><?php endif; ?>
  <?php if ($membership_notice && !$flash): ?><div class="alert-msg <?php echo $membership_notice[0]; ?>"><?php echo e($membership_notice[1]); ?></div><?php endif; ?>

  <div class="status-panel">
    <div class="status-left">
      <div class="status-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></div>
      <div>
        <?php if (!$todayRec): ?>
          <div class="status-title">Not checked in yet</div>
          <div class="status-sub">Today — <?php echo date("l, F j"); ?></div>
        <?php elseif (!$todayRec['check_out']): ?>
          <div class="status-title">Checked in at <?php echo date("g:i A", strtotime($todayRec['check_in'])); ?></div>
          <div class="status-sub">Don't forget to check out before you leave.</div>
        <?php else: ?>
          <div class="status-title">In <?php echo date("g:i A", strtotime($todayRec['check_in'])); ?> · Out <?php echo date("g:i A", strtotime($todayRec['check_out'])); ?></div>
          <div class="status-sub">Session length: <?php echo duration_text($todayRec['check_in'], $todayRec['check_out']); ?> — all done for today.</div>
        <?php endif; ?>
      </div>
    </div>

    <form method="POST">
      <?php if (!$todayRec): ?>
        <input type="hidden" name="action" value="check_in">
        <button type="submit" class="action-btn" <?php echo $membership_ok ? '' : 'disabled'; ?>>Check In</button>
      <?php elseif (!$todayRec['check_out']): ?>
        <input type="hidden" name="action" value="check_out">
        <button type="submit" class="action-btn navy">Check Out</button>
      <?php else: ?>
        <button type="button" class="action-btn" disabled>Completed</button>
      <?php endif; ?>
    </form>
  </div>

  <div class="cards-row" style="grid-template-columns:repeat(3,1fr);">
    <div class="card"><div class="label">This Week</div><div class="value"><?php echo $stats['week_count']; ?><span style="font-size:14px;color:#8a8378;font-weight:600;"> / 7 days</span></div></div>
    <div class="card"><div class="label">This Month</div><div class="value"><?php echo $stats['month_days']; ?><span style="font-size:14px;color:#8a8378;font-weight:600;"> days</span></div></div>
    <div class="card"><div class="label">Attendance Rate</div><div class="value purple"><?php echo $stats['rate']; ?>%</div><div class="sub">This month so far</div></div>
  </div>

  <div class="panel">
    <h3>Attendance History</h3>
    <?php if (count($history) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Date</th><th>Check In</th><th>Check Out</th><th>Duration</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($history as $h): ?>
        <tr>
          <td><?php echo date('M j, Y', strtotime($h['attendance_date'])); ?></td>
          <td><?php echo date('g:i A', strtotime($h['check_in'])); ?></td>
          <td><?php echo $h['check_out'] ? date('g:i A', strtotime($h['check_out'])) : '—'; ?></td>
          <td><?php echo $h['check_out'] ? duration_text($h['check_in'], $h['check_out']) : '—'; ?></td>
          <td>
            <?php if ($h['check_out']): ?><span class="badge done">Checked Out</span>
            <?php elseif ($h['attendance_date'] === $today): ?><span class="badge pending">Checked In</span>
            <?php else: ?><span class="badge neutral">No check-out</span><?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p class="empty-text">No attendance recorded yet. Your first check-in will appear here.</p>
    <?php endif; ?>
  </div>

</div>
</body>
</html>