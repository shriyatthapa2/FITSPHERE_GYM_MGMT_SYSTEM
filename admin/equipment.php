<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['equipment_name'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $qty = (int)($_POST['quantity'] ?? 0);
        if ($name === '' || $category === '' || $qty < 1) {
            $error = "Please enter a name, category and a quantity of at least 1.";
        } else {
            $pdo->prepare("INSERT INTO equipment (equipment_name, category, quantity, status) VALUES (?, ?, ?, 'Available')")
                ->execute([$name, $category, $qty]);
            header("Location: equipment.php?msg=added");
            exit();
        }
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $stmt = $pdo->prepare("SELECT status FROM equipment WHERE id = ?");
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();
        if ($current === 'Available') {
            $pdo->prepare("UPDATE equipment SET status = 'Under Maintenance' WHERE id = ?")->execute([$id]);
        } elseif ($current === 'Under Maintenance') {
            $pdo->prepare("UPDATE equipment SET status = 'Available', last_maintenance = CURDATE() WHERE id = ?")->execute([$id]);
        }
        header("Location: equipment.php?msg=updated");
        exit();
    }

    if ($action === 'remove') {
        $pdo->prepare("DELETE FROM equipment WHERE id = ?")->execute([(int)($_POST['id'] ?? 0)]);
        header("Location: equipment.php?msg=removed");
        exit();
    }
}

$total       = (int)$pdo->query("SELECT COUNT(*) FROM equipment")->fetchColumn();
$available   = (int)$pdo->query("SELECT COUNT(*) FROM equipment WHERE status='Available'")->fetchColumn();
$maintenance = (int)$pdo->query("SELECT COUNT(*) FROM equipment WHERE status='Under Maintenance'")->fetchColumn();
$equipment   = $pdo->query("SELECT * FROM equipment ORDER BY equipment_name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Equipment</title>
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
  <a href="manage_memberships.php" class="nav-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 7H4"/><path d="M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/><rect x="3" y="7" width="18" height="13" rx="2"/></svg>
    Memberships
  </a>
  <a href="equipment.php" class="nav-item active">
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
      <h1>Equipment</h1>
      <p>Manage gym equipment and keep its availability up to date.</p>
    </div>
    <div class="avatar">A</div>
  </div>

  <?php $msgs = ['added' => 'Equipment added.', 'updated' => 'Equipment status updated.', 'removed' => 'Equipment removed.']; ?>
  <?php if (isset($msgs[$_GET['msg'] ?? ''])): ?><div class="alert-msg alert-success"><?php echo $msgs[$_GET['msg']]; ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert-msg alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

  <div class="cards-row" style="grid-template-columns:repeat(3,1fr);">
    <div class="card"><div class="label">Total Equipment</div><div class="value"><?php echo $total; ?></div></div>
    <div class="card"><div class="label">Available</div><div class="value" style="color:#166534;"><?php echo $available; ?></div></div>
    <div class="card"><div class="label">Under Maintenance</div><div class="value" style="color:#92400e;"><?php echo $maintenance; ?></div></div>
  </div>

  <div class="panel">
    <h3>Add Equipment</h3>
    <form method="POST" class="register-form">
      <input type="hidden" name="action" value="add">
      <div class="form-row cols-4">
        <div class="field"><label>Equipment Name</label><input type="text" name="equipment_name" required></div>
        <div class="field"><label>Category</label><input type="text" name="category" placeholder="e.g. Cardio" required></div>
        <div class="field"><label>Quantity</label><input type="number" name="quantity" value="1" min="1" required></div>
        <button type="submit" class="register-btn">Add Equipment</button>
      </div>
    </form>
  </div>

  <div class="panel">
    <h3>Equipment Management</h3>
    <?php if (count($equipment) > 0): ?>
    <table class="att-table">
      <thead><tr><th>Equipment</th><th>Category</th><th>Quantity</th><th>Availability</th><th>Last Maintenance</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($equipment as $e): $ok = $e['status'] === 'Available'; ?>
        <tr>
          <td><?php echo htmlspecialchars($e['equipment_name']); ?></td>
          <td><?php echo htmlspecialchars($e['category']); ?></td>
          <td><?php echo (int)$e['quantity']; ?></td>
          <td><span class="badge <?php echo $ok ? 'done' : 'pending'; ?>"><?php echo $ok ? 'Available' : 'Under Maintenance'; ?></span></td>
          <td><?php echo $e['last_maintenance'] ? date('M j, Y', strtotime($e['last_maintenance'])) : '—'; ?></td>
          <td>
            <form method="POST" class="inline-form">
              <input type="hidden" name="action" value="toggle">
              <input type="hidden" name="id" value="<?php echo $e['id']; ?>">
              <button type="submit" class="link-btn purple"><?php echo $ok ? 'Send to maintenance' : 'Mark available'; ?></button>
            </form>
            <form method="POST" class="inline-form" onsubmit="return confirm('Remove this equipment?');">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="id" value="<?php echo $e['id']; ?>">
              <button type="submit" class="link-btn red">Remove</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>
      <p style="font-size:14px;color:#8a8378;">No equipment added yet.</p>
    <?php endif; ?>
  </div>

</div>
</body>
</html>