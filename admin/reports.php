<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Summary information
$total_members = (int)$pdo->query("
    SELECT COUNT(*) FROM members
")->fetchColumn();

$active_memberships = (int)$pdo->query("
    SELECT COUNT(*)
    FROM memberships
    WHERE status = 'Active'
    AND expiry_date >= CURDATE()
")->fetchColumn();

$new_this_month = (int)$pdo->query("
    SELECT COUNT(*)
    FROM members
    WHERE MONTH(join_date) = MONTH(CURDATE())
    AND YEAR(join_date) = YEAR(CURDATE())
")->fetchColumn();

// Member details
$member_details = $pdo->query("
    SELECT
        m.id,
        m.full_name,
        m.phone,
        m.height_cm,
        m.join_date,
        u.username AS member_code,
        t.full_name AS trainer_name,

        (SELECT ms.plan_name
         FROM memberships ms
         WHERE ms.member_id = m.id
         ORDER BY ms.expiry_date DESC, ms.id DESC
         LIMIT 1) AS plan_name,

        (SELECT ms.status
         FROM memberships ms
         WHERE ms.member_id = m.id
         ORDER BY ms.expiry_date DESC, ms.id DESC
         LIMIT 1) AS ms_status,

        (SELECT ms.expiry_date
         FROM memberships ms
         WHERE ms.member_id = m.id
         ORDER BY ms.expiry_date DESC, ms.id DESC
         LIMIT 1) AS expiry_date,

        (SELECT COUNT(*)
         FROM workout_plans wp
         WHERE wp.member_id = m.id) AS workout_days,

        (SELECT COUNT(*)
         FROM diet_plans dp
         WHERE dp.member_id = m.id) AS diet_count,

        (SELECT MAX(tf.created_at)
         FROM trainer_feedback tf
         WHERE tf.member_id = m.id) AS last_feedback

    FROM members m
    JOIN users u ON u.id = m.user_id
    LEFT JOIN trainers t ON t.id = m.trainer_id
    ORDER BY m.full_name
")->fetchAll();

$today_str = date('Y-m-d');
$soon_str = date('Y-m-d', strtotime('+14 days'));

// Attendance report
$days_elapsed = (int)date('j');

$attendance_report = $pdo->query("
    SELECT
        m.full_name,
        t.full_name AS trainer_name,

        (SELECT COUNT(*)
         FROM attendance a
         WHERE a.member_id = m.id
         AND MONTH(a.attendance_date) = MONTH(CURDATE())
         AND YEAR(a.attendance_date) = YEAR(CURDATE())
        ) AS days_attended,

        (SELECT MAX(a2.attendance_date)
         FROM attendance a2
         WHERE a2.member_id = m.id
        ) AS last_visit

    FROM members m
    LEFT JOIN trainers t ON t.id = m.trainer_id
    ORDER BY days_attended DESC, m.full_name
")->fetchAll();

// Member progress report
$progress_report = $pdo->query("
    SELECT
        m.full_name,
        m.height_cm,
        t.full_name AS trainer_name,

        (SELECT w.weight
         FROM weight_history w
         WHERE w.member_id = m.id
         ORDER BY w.id ASC
         LIMIT 1) AS start_w,

        (SELECT w.weight
         FROM weight_history w
         WHERE w.member_id = m.id
         ORDER BY w.id DESC
         LIMIT 1) AS cur_w

    FROM members m
    LEFT JOIN trainers t ON t.id = m.trainer_id
    ORDER BY m.full_name
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>FitSphere — Reports</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dash-body reports-page">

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

    <a href="register_member.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
        Manage Members
    </a>

    <a href="register_trainer.php" class="nav-item">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <circle cx="12" cy="7" r="4"/>
            <path d="M5 21a7 7 0 0 1 14 0"/>
        </svg>
        Manage Trainers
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

    <a href="reports.php" class="nav-item active">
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
            <h1>Reports</h1>
            <p>Member information, attendance and progress reports across all members.</p>
        </div>
        <div class="avatar">A</div>
    </div>

    <!-- Summary Cards -->
    <div class="cards-row">

        <div class="card">
            <div class="label">Total Members</div>
            <div class="value"><?php echo $total_members; ?></div>
        </div>

        <div class="card">
            <div class="label">Active Memberships</div>
            <div class="value"><?php echo $active_memberships; ?></div>
        </div>

        <div class="card">
            <div class="label">New Members</div>
            <div class="value">+<?php echo $new_this_month; ?></div>
            <div class="sub">This month</div>
        </div>

    </div>

    <!-- Member Details -->
    <div class="panel report-panel">

        <h3>Member Details</h3>

        <?php if (count($member_details) > 0): ?>

            <?php foreach ($member_details as $r): ?>

                <?php
                if ($r['plan_name'] === null) {
                    $state = 'No membership';
                    $badge = 'neutral';
                } elseif ($r['ms_status'] === 'Cancelled') {
                    $state = 'Cancelled';
                    $badge = 'expired';
                } elseif ($r['expiry_date'] < $today_str) {
                    $state = 'Expired';
                    $badge = 'expired';
                } elseif ($r['expiry_date'] <= $soon_str) {
                    $state = 'Expiring Soon';
                    $badge = 'expiring';
                } else {
                    $state = 'Active';
                    $badge = 'done';
                }

                $total_in = $r['height_cm'] > 0
                    ? (int)round($r['height_cm'] / 2.54)
                    : 0;

                $height_txt = $total_in > 0
                    ? floor($total_in / 12) . ' ft ' . ($total_in % 12) . ' in'
                    : '—';

                $workout_txt = (int)$r['workout_days'] > 0
                    ? (int)$r['workout_days'] . ' day' . ((int)$r['workout_days'] === 1 ? '' : 's')
                    : 'Not set';

                $diet_txt = (int)$r['diet_count'] > 0 ? 'Set' : 'Not set';

                $membership_txt = $r['plan_name'] !== null
                    ? $r['plan_name'] . ' (Expires ' . date('M j, Y', strtotime($r['expiry_date'])) . ')'
                    : 'No membership';
                ?>

                <div class="report-info-box">

                    <table class="report-info-table">
                        <tbody>

                            <tr>
                                <th>Member</th>
                                <td>
                                    <strong><?php echo htmlspecialchars($r['full_name']); ?></strong>
                                    (<?php echo htmlspecialchars($r['member_code']); ?>)
                                </td>
                            </tr>

                            <tr>
                                <th>Phone</th>
                                <td><?php echo htmlspecialchars($r['phone'] ?? ''); ?></td>
                            </tr>

                            <tr>
                                <th>Trainer</th>
                                <td><?php echo $r['trainer_name'] ? htmlspecialchars($r['trainer_name']) : 'Unassigned'; ?></td>
                            </tr>

                            <tr>
                                <th>Height</th>
                                <td><?php echo $height_txt; ?></td>
                            </tr>

                            <tr>
                                <th>Joined</th>
                                <td><?php echo $r['join_date'] ? date('M j, Y', strtotime($r['join_date'])) : '—'; ?></td>
                            </tr>

                            <tr>
                                <th>Membership Plan</th>
                                <td>
                                    <?php echo htmlspecialchars($membership_txt); ?>
                                    <span class="badge <?php echo $badge; ?>">
                                        <?php echo $state; ?>
                                    </span>
                                </td>
                            </tr>

                            <tr>
                                <th>Workout Plan</th>
                                <td><?php echo $workout_txt; ?></td>
                            </tr>

                            <tr>
                                <th>Diet Plan</th>
                                <td><?php echo $diet_txt; ?></td>
                            </tr>

                            <tr>
                                <th>Last Feedback</th>
                                <td>
                                    <?php echo $r['last_feedback'] ? date('M j, Y', strtotime($r['last_feedback'])) : 'None yet'; ?>
                                </td>
                            </tr>

                        </tbody>
                    </table>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="report-empty">No members yet.</p>

        <?php endif; ?>

    </div>

    <!-- Attendance Report -->
    <div class="panel report-panel">

        <h3>Attendance Report — This Month</h3>

        <?php if (count($attendance_report) > 0): ?>

            <?php foreach ($attendance_report as $r): ?>

                <?php
                $pct = round(((int)$r['days_attended'] / $days_elapsed) * 100);
                ?>

                <div class="report-info-box">

                    <table class="report-info-table">
                        <tbody>

                            <tr>
                                <th>Member</th>
                                <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                            </tr>

                            <tr>
                                <th>Trainer</th>
                                <td><?php echo $r['trainer_name'] ? htmlspecialchars($r['trainer_name']) : 'Unassigned'; ?></td>
                            </tr>

                            <tr>
                                <th>Days Attended</th>
                                <td><?php echo (int)$r['days_attended']; ?> / <?php echo $days_elapsed; ?> days</td>
                            </tr>

                            <tr>
                                <th>Attendance</th>
                                <td><?php echo $pct; ?>%</td>
                            </tr>

                            <tr>
                                <th>Last Visit</th>
                                <td>
                                    <?php echo $r['last_visit'] ? date('M j, Y', strtotime($r['last_visit'])) : 'No visits yet'; ?>
                                </td>
                            </tr>

                        </tbody>
                    </table>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="report-empty">No members yet.</p>

        <?php endif; ?>

    </div>

    <!-- Member Progress Report -->
    <div class="panel report-panel">

        <h3>Member Progress Report</h3>

        <?php if (count($progress_report) > 0): ?>

            <?php foreach ($progress_report as $r): ?>

                <?php
                $change = ($r['start_w'] !== null && $r['cur_w'] !== null)
                    ? round($r['cur_w'] - $r['start_w'], 1)
                    : null;

                $bmi = ($r['cur_w'] !== null && $r['height_cm'] > 0)
                    ? round($r['cur_w'] / pow($r['height_cm'] / 100, 2), 1)
                    : null;
                ?>

                <div class="report-info-box">

                    <table class="report-info-table">
                        <tbody>

                            <tr>
                                <th>Member</th>
                                <td><?php echo htmlspecialchars($r['full_name']); ?></td>
                            </tr>

                            <tr>
                                <th>Trainer</th>
                                <td><?php echo $r['trainer_name'] ? htmlspecialchars($r['trainer_name']) : 'Unassigned'; ?></td>
                            </tr>

                            <tr>
                                <th>Starting Weight</th>
                                <td>
                                    <?php echo $r['start_w'] !== null ? $r['start_w'] . ' kg' : 'No data yet'; ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Current Weight</th>
                                <td>
                                    <?php echo $r['cur_w'] !== null ? $r['cur_w'] . ' kg' : 'No data yet'; ?>
                                </td>
                            </tr>

                            <tr>
                                <th>Weight Change</th>
                                <td>
                                    <?php echo $change !== null ? (($change > 0 ? '+' : '') . $change . ' kg') : '—'; ?>
                                </td>
                            </tr>

                            <tr>
                                <th>BMI</th>
                                <td><?php echo $bmi ?? '—'; ?></td>
                            </tr>

                        </tbody>
                    </table>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="report-empty">No members yet.</p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>