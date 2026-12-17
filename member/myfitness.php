<?php
require_once __DIR__ . '/../includes/member_init.php';
$active = 'myfitness';

$tab = $_GET['tab'] ?? 'workout';
if (!in_array($tab, ['workout', 'diet', 'progress'], true)) {
    $tab = 'workout';
}

$todayKey = strtolower(date('D'));
$dayKey = fn($name) => substr(strtolower(trim($name)), 0, 3);

// ---------- Actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle_exercise') {

        $stmt = $pdo->prepare("
            SELECT
                e.id,
                e.status,
                e.completed_at,
                e.workout_plan_id,
                p.day_name
            FROM workout_exercises e
            JOIN workout_plans p ON p.id = e.workout_plan_id
            WHERE e.id = ? AND p.member_id = ?
        ");

        $stmt->execute([
            (int)($_POST['exercise_id'] ?? 0),
            $member_id
        ]);

        $ex = $stmt->fetch();

        if ($ex && $dayKey($ex['day_name']) === $todayKey) {

            $plan_id = (int)$ex['workout_plan_id'];

            $doneToday = (
                $ex['status'] === 'Completed'
                && $ex['completed_at']
                && substr($ex['completed_at'], 0, 10) === $today
            );

            // Update exercise status
            if ($doneToday) {

                $pdo->prepare("
                    UPDATE workout_exercises
                    SET status = 'Pending',
                        completed_at = NULL
                    WHERE id = ?
                ")->execute([$ex['id']]);

            } else {

                $pdo->prepare("
                    UPDATE workout_exercises
                    SET status = 'Completed',
                        completed_at = ?
                    WHERE id = ?
                ")->execute([
                    date('Y-m-d H:i:s'),
                    $ex['id']
                ]);
            }

            // Check whether all exercises are completed today
            $stmt = $pdo->prepare("
                SELECT
                    COUNT(*) AS total_exercises,
                    SUM(
                        CASE
                            WHEN status = 'Completed'
                            AND completed_at IS NOT NULL
                            AND DATE(completed_at) = ?
                            THEN 1
                            ELSE 0
                        END
                    ) AS completed_exercises
                FROM workout_exercises
                WHERE workout_plan_id = ?
            ");

            $stmt->execute([$today, $plan_id]);
            $result = $stmt->fetch();

            $totalExercises = (int)$result['total_exercises'];
            $completedExercises = (int)$result['completed_exercises'];

            if (
                $totalExercises > 0
                && $completedExercises === $totalExercises
            ) {

                // Save completed workout session
                $pdo->prepare("
                    INSERT INTO workout_session_history
                    (member_id, workout_plan_id, completed_date, completed_at)
                    VALUES (?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                    completed_at = VALUES(completed_at)
                ")->execute([
                    $member_id,
                    $plan_id,
                    $today,
                    date('Y-m-d H:i:s')
                ]);

            } else {

                // Remove today's session if an exercise is unchecked
                $pdo->prepare("
                    DELETE FROM workout_session_history
                    WHERE member_id = ?
                    AND workout_plan_id = ?
                    AND completed_date = ?
                ")->execute([
                    $member_id,
                    $plan_id,
                    $today
                ]);
            }
        }

        header("Location: myfitness.php?tab=workout");
        exit();
    }

    if ($action === 'log_weight') {

        $w = $_POST['weight'] ?? '';

        if (is_numeric($w) && $w >= 20 && $w <= 400) {

            $pdo->prepare("
                INSERT INTO weight_history
                (member_id, weight, logged_by, recorded_at)
                VALUES (?, ?, 'member', ?)
            ")->execute([
                $member_id,
                round((float)$w, 2),
                date('Y-m-d H:i:s')
            ]);

            header("Location: myfitness.php?tab=progress&msg=logged");

        } else {

            header("Location: myfitness.php?tab=progress&msg=invalid");
        }

        exit();
    }
}

// ---------- Workout plan ----------
$stmt = $pdo->prepare("
    SELECT *
    FROM workout_plans
    WHERE member_id = ?
    ORDER BY id
");

$stmt->execute([$member_id]);
$plans = $stmt->fetchAll();

$order = [
    'mon' => 1,
    'tue' => 2,
    'wed' => 3,
    'thu' => 4,
    'fri' => 5,
    'sat' => 6,
    'sun' => 7
];

usort(
    $plans,
    fn($a, $b) =>
        (($order[$dayKey($a['day_name'])] ?? 9)
        <=> ($order[$dayKey($b['day_name'])] ?? 9))
        ?: ($a['id'] <=> $b['id'])
);

$exercises = [];

if ($plans) {

    $ids = array_column($plans, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $pdo->prepare("
        SELECT *
        FROM workout_exercises
        WHERE workout_plan_id IN ($in)
        ORDER BY id
    ");

    $stmt->execute($ids);

    foreach ($stmt->fetchAll() as $ex) {
        $exercises[$ex['workout_plan_id']][] = $ex;
    }
}

$isDoneToday = fn($ex) =>
    $ex['status'] === 'Completed'
    && $ex['completed_at']
    && substr($ex['completed_at'], 0, 10) === $today;

$today_total = 0;
$today_done = 0;

foreach ($plans as $p) {

    if ($dayKey($p['day_name']) !== $todayKey) {
        continue;
    }

    foreach ($exercises[$p['id']] ?? [] as $ex) {

        $today_total++;

        if ($isDoneToday($ex)) {
            $today_done++;
        }
    }
}

// ---------- Diet plan ----------
$stmt = $pdo->prepare("
    SELECT dp.*, t.full_name AS trainer_name
    FROM diet_plans dp
    JOIN trainers t ON t.id = dp.trainer_id
    WHERE dp.member_id = ?
    ORDER BY dp.id DESC
    LIMIT 1
");

$stmt->execute([$member_id]);
$diet = $stmt->fetch();

$meals = [];

if ($diet) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM diet_meals
        WHERE diet_plan_id = ?
        ORDER BY id
    ");

    $stmt->execute([$diet['id']]);
    $meals = $stmt->fetchAll();
}

$total_kcal = 0;
$has_kcal = false;

foreach ($meals as $m) {

    if ($m['calories'] !== null) {
        $total_kcal += (int)$m['calories'];
        $has_kcal = true;
    }
}

// ---------- Progress ----------
$stmt = $pdo->prepare("
    SELECT weight, recorded_at, logged_by
    FROM weight_history
    WHERE member_id = ?
    ORDER BY id ASC
");

$stmt->execute([$member_id]);
$weights = $stmt->fetchAll();

$w_labels = array_map(
    fn($w) => date('M j', strtotime($w['recorded_at'])),
    $weights
);

$w_data = array_map(
    fn($w) => (float)$w['weight'],
    $weights
);

$total_change = count($w_data) >= 2
    ? round(end($w_data) - $w_data[0], 2)
    : null;

$stmt = $pdo->prepare("
    SELECT tf.feedback, tf.created_at, t.full_name
    FROM trainer_feedback tf
    JOIN trainers t ON t.id = tf.trainer_id
    WHERE tf.member_id = ?
    ORDER BY tf.created_at DESC, tf.id DESC
");

$stmt->execute([$member_id]);
$feedbacks = $stmt->fetchAll();

$messages = [
    'logged' => [
        'alert-success',
        'Weight saved. Your trainer and gym admin can now see it.'
    ],
    'invalid' => [
        'alert-error',
        'Please enter a valid weight in kg (between 20 and 400).'
    ],
];

$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$noTrainerMsg = "No trainer assigned yet — check with the front desk.";
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<title>FitSphere — My Fitness</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="dash-body">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">

    <div class="top-row">
        <div class="greeting">
            <h1>My Fitness</h1>
            <p>Your workout plan, diet plan and progress in one place.</p>
        </div>

        <div class="avatar">
            <?php echo e(strtoupper(substr($member['full_name'], 0, 1))); ?>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-msg <?php echo $flash[0]; ?>">
            <?php echo e($flash[1]); ?>
        </div>
    <?php endif; ?>

    <div class="mf-tabs">

        <a href="myfitness.php?tab=workout"
           class="mf-tab <?php echo $tab === 'workout' ? 'active' : ''; ?>">
            Workout Plan
        </a>

        <a href="myfitness.php?tab=diet"
           class="mf-tab <?php echo $tab === 'diet' ? 'active' : ''; ?>">
            Diet Plan
        </a>

        <a href="myfitness.php?tab=progress"
           class="mf-tab <?php echo $tab === 'progress' ? 'active' : ''; ?>">
            Progress
        </a>

    </div>

<?php if ($tab === 'workout'): ?>

    <div class="plan-overview">

        <div>
            <div class="plan-overview-title">
                <?php echo count($plans) > 0
                    ? 'Your Workout Plan'
                    : 'No workout plan yet'; ?>
            </div>

            <div class="plan-overview-sub">

                <?php if (count($plans) > 0): ?>

                    <?php echo count($plans); ?>
                    workout day<?php echo count($plans) === 1 ? '' : 's'; ?>
                    assigned

                    <?php echo $today_total > 0
                        ? " · Today: {$today_done} of {$today_total} exercises done"
                        : ''; ?>

                <?php else: ?>

                    Your trainer will add your plan here.

                <?php endif; ?>

            </div>
        </div>

        <div class="trainer-tag">
            <?php echo $member['trainer_name']
                ? e($member['trainer_name'])
                : 'No trainer assigned'; ?>
        </div>

    </div>

    <?php if (count($plans) === 0): ?>

        <div class="panel">
            <p class="empty-text">
                <?php echo $member['trainer_id']
                    ? "Your trainer hasn't added a workout plan yet — check back soon."
                    : $noTrainerMsg; ?>
            </p>
        </div>

    <?php endif; ?>

    <?php foreach ($plans as $p): $isToday = $dayKey($p['day_name']) === $todayKey; ?>

        <div class="panel">

            <div class="day-head">
                <div class="day-title">

                    <?php echo e($p['day_name']); ?>
                    —
                    <?php echo e($p['workout_name']); ?>

                    <?php if ($isToday): ?>
                        <span class="today-tag">TODAY</span>
                    <?php endif; ?>

                </div>
            </div>

            <?php if (!empty($p['notes'])): ?>

                <div class="trainer-note">
                    <strong>Trainer's note:</strong>
                    <?php echo e($p['notes']); ?>
                </div>

            <?php endif; ?>

            <?php if (empty($exercises[$p['id']])): ?>

                <p class="empty-text">
                    No exercises added for this day yet.
                </p>

            <?php else: ?>

                <?php foreach ($exercises[$p['id']] as $ex): $done = $isDoneToday($ex); ?>

                    <div class="ex-row">

                        <div>

                            <div class="ex-name">
                                <?php echo e($ex['exercise_name']); ?>
                            </div>

                            <?php if (!empty($ex['instructions'])): ?>

                                <div class="ex-note">
                                    <?php echo e($ex['instructions']); ?>
                                </div>

                            <?php endif; ?>

                        </div>

                        <div class="ex-right">

                            <div style="text-align:right;">

                                <div class="ex-sets">
                                    <?php echo (int)$ex['sets']; ?>
                                    sets ×
                                    <?php echo (int)$ex['reps']; ?>
                                    reps
                                </div>

                                <?php if ($ex['rest_seconds'] !== null): ?>

                                    <div class="ex-rest">
                                        Rest <?php echo (int)$ex['rest_seconds']; ?>s between sets
                                    </div>

                                <?php endif; ?>

                            </div>

                            <?php if ($isToday): ?>

                                <form method="POST">

                                    <input type="hidden"
                                           name="action"
                                           value="toggle_exercise">

                                    <input type="hidden"
                                           name="exercise_id"
                                           value="<?php echo $ex['id']; ?>">

                                    <button type="submit"
                                            class="mini-btn <?php echo $done ? 'done' : ''; ?>">

                                        <?php echo $done ? '✓ Done' : 'Mark done'; ?>

                                    </button>

                                </form>

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            <?php endif; ?>

        </div>

    <?php endforeach; ?>

<?php elseif ($tab === 'diet'): ?>

    <div class="plan-overview">

        <div>

            <div class="plan-overview-title">
                <?php echo $diet ? e($diet['plan_name']) : 'No diet plan yet'; ?>
            </div>

            <div class="plan-overview-sub">

                <?php if ($diet): ?>

                    <?php echo !empty($diet['goal'])
                        ? 'Goal: ' . e($diet['goal']) . ' · '
                        : ''; ?>

                    <?php echo count($meals); ?>
                    meal<?php echo count($meals) === 1 ? '' : 's'; ?>

                    <?php echo $has_kcal
                        ? ' · about ' . $total_kcal . ' kcal per day'
                        : ''; ?>

                <?php else: ?>

                    Your trainer will add your plan here.

                <?php endif; ?>

            </div>

        </div>

        <div class="trainer-tag">
            <?php echo $diet
                ? e($diet['trainer_name'])
                : ($member['trainer_name']
                    ? e($member['trainer_name'])
                    : 'No trainer assigned'); ?>
        </div>

    </div>

    <?php if ($diet && !empty($diet['notes'])): ?>

        <div class="trainer-note" style="margin-bottom:22px;">
            <strong>Trainer's suggestions:</strong>
            <?php echo nl2br(e($diet['notes'])); ?>
        </div>

    <?php endif; ?>

    <div class="panel">

        <h3>Meals</h3>

        <?php if (count($meals) > 0): ?>

            <table class="att-table wrap">

                <thead>
                    <tr>
                        <th style="width:17%;">Meal</th>
                        <th style="width:13%;">Time</th>

                        <?php if ($has_kcal): ?>
                            <th style="width:11%;">Calories</th>
                        <?php endif; ?>

                        <th>What to eat</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach ($meals as $m): ?>

                        <tr>

                            <td>
                                <strong><?php echo e($m['meal_type']); ?></strong>
                            </td>

                            <td>
                                <?php echo $m['meal_time']
                                    ? e($m['meal_time'])
                                    : '—'; ?>
                            </td>

                            <?php if ($has_kcal): ?>

                                <td>
                                    <?php echo $m['calories'] !== null
                                        ? (int)$m['calories'] . ' kcal'
                                        : '—'; ?>
                                </td>

                            <?php endif; ?>

                            <td>
                                <?php echo e($m['meal_description']); ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <p class="empty-text">
                <?php echo $member['trainer_id']
                    ? "Your trainer hasn't added a diet plan yet — check back soon."
                    : $noTrainerMsg; ?>
            </p>

        <?php endif; ?>

    </div>

<?php else: ?>

    <div class="panel">

        <div class="day-head">

            <h3 style="margin-bottom:0;">Weight Trend</h3>

            <?php if ($total_change !== null): ?>

                <div class="wt-pill <?php echo $total_change == 0
                    ? 'same'
                    : ($total_change < 0 ? 'down' : 'up'); ?>">

                    <?php if ($total_change < 0): ?>

                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2.5"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 5v14M19 12l-7 7-7-7"/>
                        </svg>

                    <?php elseif ($total_change > 0): ?>

                        <svg viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2.5"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 19V5M5 12l7-7 7 7"/>
                        </svg>

                    <?php endif; ?>

                    <?php echo $total_change == 0
                        ? 'No change'
                        : kg(abs($total_change)) . ' kg overall'; ?>

                </div>

            <?php endif; ?>

        </div>

        <?php if (count($w_data) > 1): ?>

            <div class="chart-box" style="margin-top:14px;">
                <canvas id="weightChart"></canvas>
            </div>

        <?php else: ?>

            <p class="empty-text" style="margin-top:12px;">
                Not enough data yet — log another weight to see your trend.
            </p>

        <?php endif; ?>

    </div>

    <div class="panel">

        <h3>Log Your Weight</h3>

        <p class="empty-text">
            Entries you add here are marked <strong>self-reported</strong>
            and are visible to your trainer and gym admin.
        </p>

        <form method="POST" class="wt-form">

            <input type="hidden" name="action" value="log_weight">

            <div class="field">

                <label>Weight (kg)</label>

                <input type="number"
                       name="weight"
                       step="0.01"
                       min="20"
                       max="400"
                       required>

            </div>

            <button type="submit" class="action-btn">
                Save Entry
            </button>

        </form>

    </div>

    <div class="panel">

        <h3>Weight History</h3>

        <?php if (count($weights) > 0): ?>

            <table class="att-table">

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Weight</th>
                        <th>BMI</th>
                        <th>Source</th>
                    </tr>
                </thead>

                <tbody>

                    <?php foreach (array_reverse($weights) as $w):
                        $b = bmi_value($w['weight'], $member['height_cm']);
                    ?>

                        <tr>

                            <td>
                                <?php echo date('M j, Y', strtotime($w['recorded_at'])); ?>
                            </td>

                            <td>
                                <?php echo kg($w['weight']); ?> kg
                            </td>

                            <td>
                                <?php echo $b !== null ? $b : '—'; ?>
                            </td>

                            <td>

                                <span class="src-tag <?php echo $w['logged_by'] === 'member'
                                    ? 'self'
                                    : 'staff'; ?>">

                                    <?php echo $w['logged_by'] === 'member'
                                        ? 'Self-reported'
                                        : 'Staff-recorded'; ?>

                                </span>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        <?php else: ?>

            <p class="empty-text">
                No weight recorded yet. Add your first entry above.
            </p>

        <?php endif; ?>

    </div>

    <div class="note-box" style="margin-bottom:22px;">
        Weight changes may be influenced by factors such as illness,
        diet, or other personal circumstances and may not be directly
        related to gym attendance.
    </div>

    <div class="panel">

        <h3>Trainer Feedback</h3>

        <?php if (count($feedbacks) > 0): ?>

            <div class="fb-list">

                <?php foreach ($feedbacks as $f): ?>

                    <div class="fb-item">

                        <p><?php echo e($f['feedback']); ?></p>

                        <div class="fb-meta">
                            — <?php echo e($f['full_name']); ?>
                            ·
                            <?php echo date('M j, Y', strtotime($f['created_at'])); ?>
                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="empty-text">
                <?php echo $member['trainer_id']
                    ? "No feedback yet — notes from " . e($member['trainer_name']) . " will appear here."
                    : $noTrainerMsg; ?>
            </p>

        <?php endif; ?>

    </div>

<?php endif; ?>

</div>

<?php if ($tab === 'progress' && count($w_data) > 1): ?>

<script>
new Chart(document.getElementById('weightChart'), {
    type: 'line',

    data: {
        labels: <?php echo json_encode($w_labels); ?>,

        datasets: [{
            data: <?php echo json_encode($w_data); ?>,
            borderColor: '#7c3aed',
            backgroundColor: 'rgba(124,58,237,0.10)',
            tension: 0.3,
            fill: true,
            pointRadius: 5,
            pointBackgroundColor: '#7c3aed',
            pointBorderColor: '#fff',
            pointBorderWidth: 2
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            y: {
                ticks: {
                    font: {
                        size: 11
                    }
                },
                grid: {
                    color: '#f0ece4'
                }
            },

            x: {
                ticks: {
                    font: {
                        size: 11
                    }
                },
                grid: {
                    display: false
                }
            }
        }
    }
});
</script>

<?php endif; ?>

</body>
</html>