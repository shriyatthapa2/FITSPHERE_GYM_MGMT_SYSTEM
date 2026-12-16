<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

function next_id(PDO $pdo, string $role, string $prefix): string {
    $stmt = $pdo->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING(username, 4) AS UNSIGNED)), 0) FROM users WHERE role = ?");
    $stmt->execute([$role]);
    return $prefix . str_pad(((int)$stmt->fetchColumn()) + 1, 3, '0', STR_PAD_LEFT);
}

$success = ''; $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name      = trim($_POST['full_name'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $password       = $_POST['password'] ?? '';

    if ($full_name === '' || $phone === '' || $specialization === '') {
        $error = "Full name, phone number and specialization are required.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        try {
            $pdo->beginTransaction();
            $new_id = next_id($pdo, 'trainer', 'TRN');

            $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'trainer')");
            $stmt->execute([$new_id, password_hash($password, PASSWORD_DEFAULT)]);
            $user_id = $pdo->lastInsertId();

            $stmt = $pdo->prepare("INSERT INTO trainers (user_id, full_name, phone, specialization) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $full_name, $phone, $specialization]);

            $pdo->commit();
            $success = "Trainer registered successfully. Trainer ID: $new_id — share it with the trainer along with the password you set.";
            $_POST = [];
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage());
            $error = "Registration failed. Please try again.";
        }
    }
}

$next_id = next_id($pdo, 'trainer', 'TRN');
$val = fn($k) => htmlspecialchars($_POST[$k] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>FitSphere — Register Trainer</title>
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
  <a href="register_trainer.php" class="nav-item active">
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
      <h1>Register New Trainer</h1>
      <p>Add a new trainer to FitSphere.</p>
    </div>
    <div class="avatar">A</div>
  </div>

  <?php if ($success): ?><div class="alert-msg alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert-msg alert-error"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>

  <div class="register-card">
    <form method="POST" class="register-form">

      <div class="form-row">
        <div class="field"><label>Full Name</label><input type="text" name="full_name" value="<?php echo $val('full_name'); ?>" required></div>
        <div class="field"><label>Trainer ID (auto-generated)</label><input type="text" value="<?php echo $next_id; ?>" disabled></div>
        <div class="field"><label>Phone</label><input type="text" name="phone" value="<?php echo $val('phone'); ?>" required></div>
      </div>

      <div class="form-row">
        <div class="field"><label>Specialization</label><input type="text" name="specialization" value="<?php echo $val('specialization'); ?>" placeholder="e.g. Strength Training" required></div>
        <div class="field"><label>Password</label><input type="password" name="password" required></div>
        <div></div>
      </div>

      <div class="register-form-footer">
        <button type="submit" class="register-btn">Register Trainer</button>
      </div>

    </form>
  </div>
</div>

</body>
</html>