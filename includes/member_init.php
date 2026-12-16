<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'member') {
    header("Location: ../auth/login.php");
    exit();
}

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }

function kg($w): string {
    return rtrim(rtrim(number_format((float)$w, 2, '.', ''), '0'), '.');
}

function bmi_value($weight, $height_cm) {
    if ($weight === null || $weight === '' || !$height_cm || $height_cm <= 0) return null;
    return round($weight / pow($height_cm / 100, 2), 1);
}

function bmi_label($bmi): string {
    if ($bmi === null) return '';
    if ($bmi < 18.5) return 'Underweight';
    if ($bmi < 25)   return 'Normal range';
    if ($bmi < 30)   return 'Overweight';
    return 'Obese range';
}

function membership_label(array $row, string $today): string {
    if ($row['status'] === 'Cancelled') return 'Cancelled';
    if ($row['expiry_date'] < $today)   return 'Expired';
    if ($row['status'] === 'Expired')   return 'Renewed';
    return 'Active';
}

// ---- Who is this member? ----
$stmt = $pdo->prepare("
    SELECT m.*, u.username AS member_code, t.full_name AS trainer_name, t.specialization AS trainer_specialization
    FROM members m
    JOIN users u ON u.id = m.user_id
    LEFT JOIN trainers t ON t.id = m.trainer_id
    WHERE m.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$member = $stmt->fetch();

if (!$member) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit();
}

$member_id = (int)$member['id'];
$today     = date('Y-m-d');

// ---- Current membership (latest by expiry) ----
$stmt = $pdo->prepare("SELECT * FROM memberships WHERE member_id = ? ORDER BY expiry_date DESC, id DESC LIMIT 1");
$stmt->execute([$member_id]);
$membership = $stmt->fetch();

$membership_state = 'none';
$days_remaining   = 0;
if ($membership) {
    $days_remaining = max(0, (int)floor((strtotime($membership['expiry_date']) - strtotime($today)) / 86400));
    if ($membership['status'] === 'Cancelled')                                  $membership_state = 'cancelled';
    elseif ($membership['expiry_date'] < $today)                                $membership_state = 'expired';
    elseif ($membership['expiry_date'] <= date('Y-m-d', strtotime('+14 days'))) $membership_state = 'expiring';
    else                                                                        $membership_state = 'active';
}
$membership_ok = in_array($membership_state, ['active', 'expiring'], true);

$membership_notice = null;
if ($membership_state === 'expiring') {
    $membership_notice = ['alert-warn', $days_remaining === 0
        ? "Your membership expires today. Please contact the front desk to renew."
        : "Your membership expires in {$days_remaining} day" . ($days_remaining === 1 ? '' : 's') . " (" . date('M j, Y', strtotime($membership['expiry_date'])) . "). Please contact the front desk to renew."];
} elseif ($membership_state === 'expired') {
    $membership_notice = ['alert-error', "Your membership expired on " . date('M j, Y', strtotime($membership['expiry_date'])) . ". Please contact the front desk to renew."];
} elseif ($membership_state === 'cancelled') {
    $membership_notice = ['alert-error', "Your membership has been cancelled. Please contact the front desk."];
} elseif ($membership_state === 'none') {
    $membership_notice = ['alert-warn', "No membership is on file for you yet. Please contact the front desk."];
}

// ---- Attendance numbers used by Dashboard and Attendance pages ----
function attendance_stats(PDO $pdo, array $member): array {
    $today       = date('Y-m-d');
    $month_start = date('Y-m-01');
    $join        = $member['join_date'] ?: $month_start;
    $window      = $join > $month_start ? $join : $month_start;   // fair rate for members who joined mid-month
    $window_days = max(1, (int)floor((strtotime($today) - strtotime($window)) / 86400) + 1);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM attendance WHERE member_id = ? AND attendance_date BETWEEN ? AND ?");
    $stmt->execute([$member['id'], $window, $today]);
    $month_days = (int)$stmt->fetchColumn();

    $week_start = date('Y-m-d', strtotime('monday this week'));
    $week_end   = date('Y-m-d', strtotime($week_start . ' +6 days'));
    $stmt = $pdo->prepare("SELECT attendance_date FROM attendance WHERE member_id = ? AND attendance_date BETWEEN ? AND ?");
    $stmt->execute([$member['id'], $week_start, $week_end]);
    $present = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $flags = [];
    for ($i = 0; $i < 7; $i++) {
        $flags[] = in_array(date('Y-m-d', strtotime($week_start . " +$i days")), $present, true) ? 1 : 0;
    }

    return [
        'rate'        => min(100, (int)round($month_days / $window_days * 100)),
        'month_days'  => $month_days,
        'window_days' => $window_days,
        'week_flags'  => $flags,
        'week_count'  => array_sum($flags),
    ];
}

// ---- Today's workout (matches the trainer's day name, e.g. "Monday" or "Mon") ----
function todays_workout(PDO $pdo, int $member_id): array {
    $key   = strtolower(date('D'));
    $today = date('Y-m-d');

    $stmt = $pdo->prepare("SELECT * FROM workout_plans WHERE member_id = ? ORDER BY id");
    $stmt->execute([$member_id]);
    $all = $stmt->fetchAll();

    $plans = [];
    foreach ($all as $p) {
        if (substr(strtolower(trim($p['day_name'])), 0, 3) === $key) $plans[] = $p;
    }

    $total = 0; $done = 0;
    if ($plans) {
        $ids = array_column($plans, 'id');
        $in  = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT status, completed_at FROM workout_exercises WHERE workout_plan_id IN ($in)");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $ex) {
            $total++;
            if ($ex['status'] === 'Completed' && $ex['completed_at'] && substr($ex['completed_at'], 0, 10) === $today) $done++;
        }
    }
    return ['all_count' => count($all), 'plans' => $plans, 'total' => $total, 'done' => $done];
}