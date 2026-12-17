<?php
require_once __DIR__ . '/../includes/member_init.php';
$active = 'dashboard';

$stats = attendance_stats($pdo, $member);
$tw    = todays_workout($pdo, $member_id);

$stmt = $pdo->prepare("SELECT weight FROM weight_history WHERE member_id = ? ORDER BY id DESC LIMIT 2");
$stmt->execute([$member_id]);
$ws = $stmt->fetchAll(PDO::FETCH_COLUMN);

$current_weight  = $ws[0] ?? null;
$previous_weight = $ws[1] ?? null;

$change = ($current_weight !== null && $previous_weight !== null)
    ? round($current_weight - $previous_weight, 2)
    : null;

$bmi = bmi_value($current_weight, $member['height_cm']);

$stmt = $pdo->prepare("
    SELECT tf.feedback, tf.created_at, t.full_name
    FROM trainer_feedback tf
    JOIN trainers t ON t.id = tf.trainer_id
    WHERE tf.member_id = ?
    ORDER BY tf.created_at DESC, tf.id DESC
    LIMIT 1
");
$stmt->execute([$member_id]);
$feedback = $stmt->fetch();

$day_labels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>FitSphere — Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="dash-body member-dashboard-page">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">

    <div class="top-row">
        <div class="greeting">
            <h1>Welcome back, <?php echo e($member['full_name']); ?></h1>
            <p><?php echo date("l, F j, Y"); ?> — here's your fitness snapshot.</p>
        </div>

        <div class="avatar">
            <?php echo e(strtoupper(substr($member['full_name'], 0, 1))); ?>
        </div>
    </div>

    <!-- Summary Cards -->

    <div class="cards-row">

        <!-- Today's Workout -->
        <div class="card">
            <div class="label">Today's Workout</div>

            <?php if ($tw['all_count'] === 0): ?>

                <div class="value sm">—</div>

            <?php elseif (count($tw['plans']) === 0): ?>

                <div class="value sm">Rest Day</div>

            <?php else: ?>

                <div class="value sm">
                    <?php echo e(implode(' + ', array_column($tw['plans'], 'workout_name'))); ?>
                </div>

                <div class="sub">
                    <?php echo $tw['total']; ?>
                    exercise<?php echo $tw['total'] === 1 ? '' : 's'; ?>
                </div>

            <?php endif; ?>
        </div>

        <!-- Goal Status -->
        <div class="card">
            <div class="label">Goal Status</div>

            <?php if ($tw['total'] > 0 && $tw['done'] === $tw['total']): ?>

                <div class="badge done" style="margin-top:8px;">
                    Goal Achieved
                </div>

            <?php endif; ?>
        </div>

        <!-- Attendance -->
        <div class="card">
            <div class="label">Attendance</div>

            <div class="value purple">
                <?php echo $stats['month_days']; ?> days
            </div>
        </div>

        <!-- Membership -->
        <div class="card">
            <div class="label">Membership</div>

            <?php if ($membership): ?>

                <div class="value sm">
                    <?php echo e($membership['plan_name']); ?>
                </div>

                <div class="sub">

                    <?php if ($membership_ok): ?>

                        <?php echo $days_remaining; ?>
                        day<?php echo $days_remaining === 1 ? '' : 's'; ?>
                        remaining

                    <?php elseif ($membership_state === 'expired'): ?>

                        Expired
                        <?php echo date('M j, Y', strtotime($membership['expiry_date'])); ?>

                    <?php else: ?>

                        Cancelled

                    <?php endif; ?>

                </div>

            <?php endif; ?>
        </div>

    </div>

    <!-- Weight & BMI -->

    <div class="panel weight-panel">

        <div class="weight-panel-head">
            <h3>Weight &amp; BMI</h3>

            <a href="myfitness.php?tab=progress" class="panel-link">
                View progress &rarr;
            </a>
        </div>

        <div class="wt-grid">

            <!-- Previous Weight -->
            <div class="wt-stat">
                <div class="lbl">Previous</div>

                <div class="val">
                    <?php echo $previous_weight !== null
                        ? kg($previous_weight) . '<span class="unit"> kg</span>'
                        : '—'; ?>
                </div>
            </div>

            <!-- Current Weight -->
            <div class="wt-stat">
                <div class="lbl">Current</div>

                <div class="val">
                    <?php echo $current_weight !== null
                        ? kg($current_weight) . '<span class="unit"> kg</span>'
                        : 'Not recorded'; ?>
                </div>
            </div>

            <!-- Weight Change -->
            <div class="wt-stat">
                <div class="lbl">Change</div>

                <?php if ($change === null): ?>

                    <div class="val" style="font-size:16px;color:#a39a89;">
                        Not enough data yet
                    </div>

                <?php elseif ($change == 0): ?>

                    <div class="wt-pill same">
                        No change
                    </div>

                <?php elseif ($change < 0): ?>

                    <div class="wt-pill down">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 5v14M19 12l-7 7-7-7"/>
                        </svg>

                        <?php echo kg(abs($change)); ?> kg
                    </div>

                <?php else: ?>

                    <div class="wt-pill up">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 19V5M5 12l7-7 7 7"/>
                        </svg>

                        <?php echo kg($change); ?> kg
                    </div>

                <?php endif; ?>
            </div>

            <!-- BMI -->
            <div class="wt-stat">
                <div class="lbl">BMI</div>

                <div class="val" style="color:var(--purple);">
                    <?php echo $bmi !== null ? $bmi : '—'; ?>
                </div>

                <?php if ($bmi !== null): ?>

                    <div class="sub">
                        <?php echo bmi_label($bmi); ?>
                    </div>

                <?php endif; ?>
            </div>

        </div>

        <div class="note-box">
            Weight changes may be influenced by factors such as illness, diet, or other personal circumstances and may not be directly related to gym attendance.
        </div>

    </div>

    <!-- Trainer Feedback and Weekly Attendance -->

    <div class="two-equal">

        <!-- Trainer Feedback Panel -->
        <div class="panel">
            <h3>Trainer Feedback</h3>

            <?php if ($feedback): ?>

                <div class="fb-item">
                    <p><?php echo e($feedback['feedback']); ?></p>

                    <div class="fb-meta">
                        — <?php echo e($feedback['full_name']); ?> ·
                        <?php echo date('M j, Y', strtotime($feedback['created_at'])); ?>
                    </div>
                </div>

                <a href="myfitness.php?tab=progress" class="panel-link">
                    All feedback &rarr;
                </a>

            <?php elseif (!$member['trainer_id']): ?>

                <p class="empty-text">
                    No trainer assigned yet — check with the front desk.
                </p>

            <?php else: ?>

                <p class="empty-text">
                    No feedback yet — notes from
                    <?php echo e($member['trainer_name']); ?>
                    will appear here.
                </p>

            <?php endif; ?>
        </div>

        <!-- Weekly Attendance Panel -->
        <div class="panel">
            <h3>This Week's Attendance</h3>

            <div class="chart-box" style="height:170px;">
                <canvas id="weekChart"></canvas>
            </div>

            <p class="empty-text" style="margin-top:10px;">
                <?php echo $stats['week_count']; ?> of 7 days this week
            </p>
        </div>

    </div>

</div>

<script>
new Chart(document.getElementById('weekChart'), {
    type: 'bar',

    data: {
        labels: <?php echo json_encode($day_labels); ?>,

        datasets: [{
            data: <?php echo json_encode($stats['week_flags']); ?>,
            backgroundColor: '#7c3aed',
            borderRadius: 6,
            maxBarThickness: 34
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            },

            tooltip: {
                callbacks: {
                    label: function (c) {
                        return c.parsed.y ? 'Attended' : 'No visit';
                    }
                }
            }
        },

        scales: {
            y: {
                display: false,
                min: 0,
                max: 1
            },

            x: {
                grid: {
                    display: false
                },

                ticks: {
                    font: {
                        size: 12
                    }
                }
            }
        }
    }
});
</script>

</body>
</html>