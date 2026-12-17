<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

function next_id(PDO $pdo, string $role, string $prefix): string {
    $stmt = $pdo->prepare("
        SELECT COALESCE(MAX(CAST(SUBSTRING(username, 4) AS UNSIGNED)), 0)
        FROM users
        WHERE role = ?
    ");

    $stmt->execute([$role]);

    return $prefix . str_pad(((int)$stmt->fetchColumn()) + 1, 3, '0', STR_PAD_LEFT);
}

$success = '';
$error = '';

$valid_plans = ['Basic', 'Standard', 'Premium'];

$trainers = $pdo->query("
    SELECT id, full_name
    FROM trainers
    ORDER BY full_name
")->fetchAll();

$trainer_ids = array_column($trainers, 'id');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $full_name  = trim($_POST['full_name'] ?? '');
    $phone      = trim($_POST['phone'] ?? '');
    $password   = $_POST['password'] ?? '';

    $height_ft  = trim($_POST['height_ft'] ?? '');
    $height_in  = trim($_POST['height_in'] ?? '');

    $height_cm = '';

    if (ctype_digit($height_ft) && is_numeric($height_in)) {
        $height_cm = round(
            ((int)$height_ft * 12 + (float)$height_in) * 2.54,
            2
        );
    }

    $weight     = $_POST['weight_kg'] ?? '';
    $trainer_id = $_POST['trainer_id'] ?? '';
    $plan_name  = $_POST['plan_name'] ?? '';
    $start_date = $_POST['start_date'] ?? '';

    $date_ok = DateTime::createFromFormat('Y-m-d', $start_date);

    if ($full_name === '' || $phone === '') {

        $error = "Full name and phone number are required.";

    } elseif (strlen($password) < 6) {

        $error = "Password must be at least 6 characters.";

    } elseif (
        !ctype_digit($height_ft) ||
        (int)$height_ft < 3 ||
        (int)$height_ft > 8 ||
        !is_numeric($height_in) ||
        $height_in < 0 ||
        $height_in >= 12
    ) {

        $error = "Enter a valid height: feet from 3 to 8 and inches from 0 to 11 (for example 5 ft 9 in).";

    } elseif (!is_numeric($weight) || $weight < 20 || $weight > 400) {

        $error = "Enter a valid weight in kg (for example 70.25).";

    } elseif (!in_array($plan_name, $valid_plans, true)) {

        $error = "Please choose a membership plan.";

    } elseif (!$date_ok) {

        $error = "Please choose a valid start date.";

    } elseif (
        $trainer_id !== '' &&
        !in_array((int)$trainer_id, array_map('intval', $trainer_ids), true)
    ) {

        $error = "Selected trainer does not exist.";

    } else {

        try {

            $pdo->beginTransaction();

            $new_id = next_id($pdo, 'member', 'MEM');

            // Create member login account
            $stmt = $pdo->prepare("
                INSERT INTO users (username, password, role)
                VALUES (?, ?, 'member')
            ");

            $stmt->execute([
                $new_id,
                password_hash($password, PASSWORD_DEFAULT)
            ]);

            $user_id = $pdo->lastInsertId();

            // Register member details
            $stmt = $pdo->prepare("
                INSERT INTO members
                (user_id, full_name, phone, height_cm, trainer_id, join_date)
                VALUES (?, ?, ?, ?, ?, CURDATE())
            ");

            $stmt->execute([
                $user_id,
                $full_name,
                $phone,
                $height_cm,
                $trainer_id !== '' ? $trainer_id : null
            ]);

            $member_id = $pdo->lastInsertId();

            // Save initial weight
            $stmt = $pdo->prepare("
                INSERT INTO weight_history
                (member_id, weight, logged_by, recorded_at)
                VALUES (?, ?, 'admin', NOW())
            ");

            $stmt->execute([
                $member_id,
                $weight
            ]);

            // Create membership
            $expiry = date('Y-m-d', strtotime($start_date . ' +1 year'));

            $stmt = $pdo->prepare("
                INSERT INTO memberships
                (member_id, plan_name, start_date, expiry_date, status)
                VALUES (?, ?, ?, ?, 'Active')
            ");

            $stmt->execute([
                $member_id,
                $plan_name,
                $start_date,
                $expiry
            ]);

            $pdo->commit();

            $success = "Member registered successfully. Member ID: $new_id — share it with the member along with the password you set.";

            $_POST = [];

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());

            $error = "Registration failed. Please try again.";
        }
    }
}

$next_id = next_id($pdo, 'member', 'MEM');

$val = fn($k) => htmlspecialchars($_POST[$k] ?? '');

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>FitSphere — Register Member</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dash-body">

<div class="sidebar">

    <div class="sidebar-logo-wrap">
        <div class="logo-mark">
            <span class="bar bar-1"></span>
            <span class="bar bar-2"></span>
            <div class="logo-box">FS</div>
            <span class="bar bar-3"></span>
            <span class="bar bar-4"></span>
            <span class="brand-word">FITSPHERE</span>
        </div>

        <div class="brand-underline"></div>
    </div>

    <a href="dashboard.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <rect x="3" y="3" width="7" height="7"/>
            <rect x="14" y="3" width="7" height="7"/>
            <rect x="3" y="14" width="7" height="7"/>
            <rect x="14" y="14" width="7" height="7"/>
        </svg>
        Dashboard
    </a>

    <a href="register_trainer.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="7" r="4"/>
            <path d="M5 21a7 7 0 0 1 14 0"/>
        </svg>
        Manage Trainers
    </a>

    <a href="register_member.php" class="nav-item active">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Manage Members
    </a>

    <a href="manage_memberships.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M20 7H4"/>
            <path d="M6 7V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2"/>
            <rect x="3" y="7" width="18" height="13" rx="2"/>
        </svg>
        Memberships
    </a>

    <a href="equipment.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 4v16"></path>
            <path d="M18 4v16"></path>
            <path d="M3 8v8"></path>
            <path d="M21 8v8"></path>
            <path d="M6 12h12"></path>
            <path d="M3 10h3"></path>
            <path d="M18 10h3"></path>
            <path d="M3 14h3"></path>
            <path d="M18 14h3"></path>
        </svg>
        Equipment
    </a>

    <a href="reports.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M3 17l6-6 4 4 8-9"/>
        </svg>
        Reports
    </a>

    <a href="../auth/logout.php" class="logout-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
            <path d="M16 17l5-5-5-5M21 12H9"/>
        </svg>
        Logout
    </a>

</div>

<div class="main">

    <div class="top-row">

        <div class="greeting">
            <h1>Register New Member</h1>
            <p>Add a new member to FitSphere.</p>
        </div>

        <div class="avatar">A</div>

    </div>

    <?php if ($success): ?>
        <div class="alert-msg alert-success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-msg alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="register-card">

        <form method="POST" class="register-form">

            <div class="form-row">

                <div class="field">
                    <label>Full Name</label>
                    <input
                        type="text"
                        name="full_name"
                        value="<?php echo $val('full_name'); ?>"
                        required
                    >
                </div>

                <div class="field">
                    <label>Member ID (auto-generated)</label>
                    <input
                        type="text"
                        value="<?php echo $next_id; ?>"
                        disabled
                    >
                </div>

                <div class="field">
                    <label>Phone Number</label>
                    <input
                        type="text"
                        name="phone"
                        value="<?php echo $val('phone'); ?>"
                        required
                    >
                </div>

            </div>

            <div class="form-row">

                <div class="field">
                    <label>Password</label>
                    <input
                        type="password"
                        name="password"
                        required
                    >
                </div>

                <div class="field">
                    <label>Height (feet / inches)</label>

                    <div style="display:flex; gap:10px;">

                        <input
                            type="number"
                            name="height_ft"
                            min="3"
                            max="8"
                            step="1"
                            placeholder="Feet"
                            value="<?php echo $val('height_ft'); ?>"
                            required
                        >

                        <input
                            type="number"
                            name="height_in"
                            min="0"
                            max="11.9"
                            step="0.1"
                            placeholder="Inches"
                            value="<?php echo $val('height_in'); ?>"
                            required
                        >

                    </div>
                </div>

                <div class="field">
                    <label>Weight (kg)</label>
                    <input
                        type="number"
                        step="0.01"
                        name="weight_kg"
                        value="<?php echo $val('weight_kg'); ?>"
                        required
                    >
                </div>

            </div>

            <div class="form-row">

                <div class="field">
                    <label>Assign Trainer</label>

                    <select name="trainer_id">

                        <option value="">Unassigned</option>

                        <?php foreach ($trainers as $t): ?>

                            <option
                                value="<?php echo $t['id']; ?>"
                                <?php echo (($_POST['trainer_id'] ?? '') == $t['id']) ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($t['full_name']); ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label>Membership Plan</label>

                    <select name="plan_name" required>

                        <?php foreach ($valid_plans as $p): ?>

                            <option
                                value="<?php echo $p; ?>"
                                <?php echo (($_POST['plan_name'] ?? '') === $p) ? 'selected' : ''; ?>
                            >
                                <?php echo $p; ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label>Start Date</label>

                    <input
                        type="date"
                        name="start_date"
                        value="<?php echo $val('start_date') ?: date('Y-m-d'); ?>"
                        required
                    >
                </div>

            </div>

            <div class="register-form-footer">

                <button type="submit" class="register-btn">
                    Register Member
                </button>

            </div>

        </form>

    </div>

</div>

</body>
</html>