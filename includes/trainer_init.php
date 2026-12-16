<?php
session_start();
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'trainer') {
    header("Location: ../auth/login.php");
    exit();
}

$stmt = $pdo->prepare("SELECT t.*, u.username AS trainer_code FROM trainers t JOIN users u ON u.id = t.user_id WHERE t.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$trainer = $stmt->fetch();

if (!$trainer) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

$trainer_id = (int)$trainer['id'];
$today      = date('Y-m-d');

// Only members assigned to THIS trainer are ever visible or editable
$stmt = $pdo->prepare("SELECT m.*, u.username AS member_code FROM members m JOIN users u ON u.id = m.user_id WHERE m.trainer_id = ? ORDER BY m.full_name");
$stmt->execute([$trainer_id]);
$members = $stmt->fetchAll();

$selected = null;
$req = (int)($_GET['member'] ?? $_POST['member_id'] ?? 0);
foreach ($members as $m) {
    if ((int)$m['id'] === $req) { $selected = $m; break; }
}
if (!$selected && $members) $selected = $members[0];

// Everything a trainer needs to know about one member, from the same tables Admin and Member use
function member_snapshot(PDO $pdo, array $m, string $today): array {
    $id = (int)$m['id'];

    $q = $pdo->prepare("SELECT weight FROM weight_history WHERE member_id = ? ORDER BY recorded_at DESC, id DESC LIMIT 1");
    $q->execute([$id]);  $cur = $q->fetchColumn();
    $q = $pdo->prepare("SELECT weight FROM weight_history WHERE member_id = ? ORDER BY recorded_at ASC, id ASC LIMIT 1");
    $q->execute([$id]);  $start = $q->fetchColumn();
    $q = $pdo->prepare("SELECT COUNT(*) FROM weight_history WHERE member_id = ?");
    $q->execute([$id]);  $wcount = (int)$q->fetchColumn();

    $cur   = ($cur === false)   ? null : (float)$cur;
    $start = ($start === false) ? null : (float)$start;
    $change = ($wcount >= 2 && $cur !== null && $start !== null) ? round($cur - $start, 2) : null;

    $q = $pdo->prepare("SELECT * FROM memberships WHERE member_id = ? ORDER BY expiry_date DESC, id DESC LIMIT 1");
    $q->execute([$id]);  $ms = $q->fetch();
    $state = 'none'; $days_left = 0;
    if ($ms) {
        $days_left = max(0, (int)floor((strtotime($ms['expiry_date']) - strtotime($today)) / 86400));
        if ($ms['status'] === 'Cancelled')                                                       $state = 'cancelled';
        elseif ($ms['expiry_date'] < $today)                                                     $state = 'expired';
        elseif ($ms['expiry_date'] <= date('Y-m-d', strtotime($today . ' +14 days')))            $state = 'expiring';
        else                                                                                     $state = 'active';
    }

    $month_start = date('Y-m-01', strtotime($today));
    $join   = $m['join_date'] ?: $month_start;
    $from   = $join > $month_start ? $join : $month_start;            // fair rate for mid-month joiners
    $window = max(1, (int)floor((strtotime($today) - strtotime($from)) / 86400) + 1);
    $q = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id = ? AND attendance_date BETWEEN ? AND ?");
    $q->execute([$id, $from, $today]);  $month_days = (int)$q->fetchColumn();
    $q = $pdo->prepare("SELECT MAX(attendance_date) FROM attendance WHERE member_id = ?");
    $q->execute([$id]);  $last_visit = $q->fetchColumn() ?: null;
    $q = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id = ? AND attendance_date = ?");
    $q->execute([$id, $today]);  $in_today = (int)$q->fetchColumn() > 0;

    $q = $pdo->prepare("SELECT COUNT(*) FROM workout_plans WHERE member_id = ?");
    $q->execute([$id]);  $workout_days = (int)$q->fetchColumn();
    $q = $pdo->prepare("SELECT COUNT(*) FROM diet_plans WHERE member_id = ?");
    $q->execute([$id]);  $has_diet = (int)$q->fetchColumn() > 0;
    $q = $pdo->prepare("SELECT MAX(created_at) FROM trainer_feedback WHERE member_id = ?");
    $q->execute([$id]);  $lf = $q->fetchColumn();

    return [
        'cur_weight' => $cur, 'change' => $change,
        'bmi' => bmi_value($cur, $m['height_cm']),
        'membership_state' => $state, 'plan' => $ms['plan_name'] ?? null, 'expiry' => $ms['expiry_date'] ?? null, 'days_left' => $days_left,
        'month_days' => $month_days, 'window_days' => $window, 'rate' => min(100, (int)round($month_days / $window * 100)),
        'last_visit' => $last_visit, 'checked_in_today' => $in_today,
        'workout_days' => $workout_days, 'has_diet' => $has_diet,
        'last_feedback' => $lf ? substr($lf, 0, 10) : null,
    ];
}

$state_text  = ['active' => 'Active', 'expiring' => 'Expiring Soon', 'expired' => 'Expired', 'cancelled' => 'Cancelled', 'none' => 'No membership'];
$state_badge = ['active' => 'done', 'expiring' => 'expiring', 'expired' => 'expired', 'cancelled' => 'expired', 'none' => 'neutral'];