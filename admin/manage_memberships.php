<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

function membership_state(string $status, string $expiry): string {
    $today = strtotime(date('Y-m-d'));
    if ($status === 'Cancelled') return 'cancelled';
    $e = strtotime($expiry);
    if ($e < $today) return 'expired';
    if ($e <= strtotime('+14 days', $today)) return 'expiring';
    return 'active';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $mid    = (int)($_POST['membership_id'] ?? 0);

    $stmt = $pdo->prepare("SELECT * FROM memberships WHERE id = ?");
    $stmt->execute([$mid]);
    $row = $stmt->fetch();

    if ($row && $action === 'cancel') {
        $pdo->prepare("UPDATE memberships SET status = 'Cancelled' WHERE id = ?")->execute([$mid]);
        header("Location: manage_memberships.php?msg=cancelled");
        exit();
    }

    if ($row && $action === 'renew') {
        // Renewing early keeps the remaining days: new period starts at the current expiry.
        // Expired/cancelled memberships restart from today.
        $today = strtotime(date('Y-m-d'));
        $base  = ($row['status'] === 'Cancelled') ? $today : max(strtotime($row['expiry_date']), $today);
        $start  = date('Y-m-d', $base);
        $expiry = date('Y-m-d', strtotime('+1 year', $base));

        try {
            $pdo->beginTransaction();
            // Old active period is superseded by the new one (history is kept, nothing deleted)
            $pdo->prepare("UPDATE memberships SET status = 'Expired' WHERE member_id = ? AND status = 'Active'")->execute([$row['member_id']]);
            $pdo->prepare("INSERT INTO memberships (member_id, plan_name, start_date, expiry_date, status) VALUES (?, ?, ?, ?, 'Active')")
                ->execute([$row['member_id'], $row['plan_name'], $start, $expiry]);
            $pdo->commit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
        }
        header("Location: manage_memberships.php?msg=renewed");
        exit();
    }
}

// Latest membership per member
$rows = $pdo->query("
    SELECT mem.id, mem.plan_name, mem.start_date, mem.expiry_date, mem.status, m.full_name
    FROM memberships mem
    JOIN members m ON m.id = mem.member_id
    WHERE mem.id = (
        SELECT x.id FROM memberships x WHERE x.member_id = mem.member_id
        ORDER BY x.expiry_date DESC, x.id DESC LIMIT 1
    )
    ORDER BY mem.expiry_date ASC
")->fetchAll();

$total_members = (int)$pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$counts = ['active' => 0, 'expiring' => 0, 'expired' => 0, 'cancelled' => 0];
$plan_counts = ['Basic' => 0, 'Standard' => 0, 'Premium' => 0];

foreach ($rows as &$r) {
    $r['state'] = membership_state($r['status'], $r['expiry_date']);
    $counts[$r['state']]++;
    if (in_array($r['state'], ['active', 'expiring'], true) && isset($plan_counts[$r['plan_name']])) {
        $plan_counts[$r['plan_name']]++;
    }
}
unset($r);
$plan_total = array_sum($plan_counts);
$plan_colors = ['Basic' => '#e8ded0', 'Standard' => '#c4b5fd', 'Premium' => '#7c3aed'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Memberships</title>
<link rel="stylesheet" href="../assets/css/style.css">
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
  <a href="manage_memberships.php" class="nav-item active">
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
      <h1>Memberships</h1>
      <p>Track membership status and see which members need attention.</p>
    </div>
    <div class="avatar">A</div>
  </div>

  <?php if (($_GET['msg'] ?? '') === 'renewed'): ?><div class="alert-msg alert-success">Membership renewed successfully.</div><?php endif; ?>
  <?php if (($_GET['msg'] ?? '') === 'cancelled'): ?><div class="alert-msg alert-success">Membership cancelled.</div><?php endif; ?>

  <div class="cards-row">
    <div class="card"><div class="label">Total Members</div><div class="value"><?php echo $total_members; ?></div></div>
    <div class="card"><div class="label">Active</div><div class="value" style="color:#166534;"><?php echo $counts['active']; ?></div></div>
    <div class="card"><div class="label">Expiring Soon</div><div class="value" style="color:#92400e;"><?php echo $counts['expiring']; ?></div><div class="sub">Within 14 days</div></div>
    <div class="card"><div class="label">Expired / Cancelled</div><div class="value" style="color:#991b1b;"><?php echo $counts['expired'] + $counts['cancelled']; ?></div></div>
  </div>

  <div class="panel">
    <h3>Plan Breakdown</h3>
    <div class="mm-plan-row">
      <?php foreach ($plan_counts as $plan => $count):
          $pct = $plan_total > 0 ? round(($count / $plan_total) * 100, 1) : 0;
      ?>
      <div class="mm-plan-card">
        <div class="mm-plan-name"><?php echo $plan; ?></div>
        <div class="mm-plan-count"><strong><?php echo $count; ?></strong>Members</div>
        <div class="mm-bar-track"><div class="mm-bar-fill" style="width:<?php echo $pct; ?>%;background:<?php echo $plan_colors[$plan]; ?>;"></div></div>
        <div class="mm-plan-pct"><?php echo $pct; ?>%</div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="panel">
    <h3>Membership Management</h3>
    <?php if (count($rows) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Member</th><th>Plan</th><th>Start Date</th><th>Expiry Date</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): $s = $r['state']; ?>
        <tr>
          <td><?php echo htmlspecialchars($r['full_name']); ?></td>
          <td><?php echo htmlspecialchars($r['plan_name']); ?></td>
          <td><?php echo date('M j, Y', strtotime($r['start_date'])); ?></td>
          <td><?php echo date('M j, Y', strtotime($r['expiry_date'])); ?></td>
          <td>
            <?php if ($s === 'active'): ?><span class="badge done">Active</span>
            <?php elseif ($s === 'expiring'): ?><span class="badge expiring">Expiring Soon</span>
            <?php elseif ($s === 'expired'): ?><span class="badge expired">Expired</span>
            <?php else: ?><span class="badge expired">Cancelled</span><?php endif; ?>
          </td>
          <td>
            <?php if (in_array($s, ['expiring', 'expired', 'cancelled'], true)): ?>
              <form method="POST" class="inline-form">
                <input type="hidden" name="membership_id" value="<?php echo $r['id']; ?>">
                <input type="hidden" name="action" value="renew">
                <button type="submit" class="link-btn green">Renew</button>
              </form>
            <?php endif; ?>
            <?php if (in_array($s, ['active', 'expiring'], true)): ?>
              <form method="POST" class="inline-form" onsubmit="return confirm('Cancel this membership?');">
                <input type="hidden" name="membership_id" value="<?php echo $r['id']; ?>">
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="link-btn red">Cancel</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p style="font-size:14px;color:#8a8378;">No memberships yet. Register a member to get started.</p>
    <?php endif; ?>
  </div>

</div>
</body>
</html>