<?php
require_once __DIR__ . '/../includes/member_init.php';

$active = 'achievements';

/*
|--------------------------------------------------------------------------
| FETCH COMPLETED WORKOUT SESSIONS
|--------------------------------------------------------------------------
| workout_session_history stores one record when all exercises
| in a workout plan are completed on a particular date.
*/

$stmt = $pdo->prepare("
    SELECT id, completed_date, completed_at
    FROM workout_session_history
    WHERE member_id = ?
    ORDER BY completed_date ASC, completed_at ASC, id ASC
");

$stmt->execute([$member_id]);
$workout_sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

/*
|--------------------------------------------------------------------------
| CALCULATE COMPLETED WORKOUTS AND DIFFERENT DAYS
|--------------------------------------------------------------------------
*/

$total_completed_workouts = count($workout_sessions);

$completed_dates = [];

foreach ($workout_sessions as $session) {
    $completed_dates[] = $session['completed_date'];
}

$completed_dates = array_values(array_unique($completed_dates));
sort($completed_dates);

$total_completed_days = count($completed_dates);

/*
|--------------------------------------------------------------------------
| DEFINE AUTOMATIC ACHIEVEMENTS
|--------------------------------------------------------------------------
*/

$achievement_rules = [];

/* First completed workout */

if ($total_completed_workouts >= 1) {

    $achievement_rules[] = [
        'name' => 'First Workout Completed',
        'description' => 'Successfully completed your first assigned workout.',
        'date' => $workout_sessions[0]['completed_date']
    ];
}

/* Five completed workouts */

if ($total_completed_workouts >= 5) {

    $achievement_rules[] = [
        'name' => '5 Workouts Completed',
        'description' => 'Successfully completed 5 assigned workouts.',
        'date' => $workout_sessions[4]['completed_date']
    ];
}

/* Ten completed workouts */

if ($total_completed_workouts >= 10) {

    $achievement_rules[] = [
        'name' => '10 Workouts Completed',
        'description' => 'Successfully completed 10 assigned workouts.',
        'date' => $workout_sessions[9]['completed_date']
    ];
}

/* Completed workouts on five different dates */

if ($total_completed_days >= 5) {

    $achievement_rules[] = [
        'name' => 'Consistent Goal Completion',
        'description' => 'Completed assigned workout goals on 5 different days.',
        'date' => $completed_dates[4]
    ];
}

/*
|--------------------------------------------------------------------------
| SAVE NEWLY EARNED ACHIEVEMENTS
|--------------------------------------------------------------------------
| Each achievement is saved only once.
*/

foreach ($achievement_rules as $achievement) {

    $check = $pdo->prepare("
        SELECT id
        FROM achievements
        WHERE member_id = ?
        AND achievement_name = ?
        LIMIT 1
    ");

    $check->execute([
        $member_id,
        $achievement['name']
    ]);

    if (!$check->fetch()) {

        $insert = $pdo->prepare("
            INSERT INTO achievements
            (member_id, achievement_name, description, achieved_at)
            VALUES (?, ?, ?, ?)
        ");

        $insert->execute([
            $member_id,
            $achievement['name'],
            $achievement['description'],
            $achievement['date']
        ]);
    }
}

/*
|--------------------------------------------------------------------------
| FETCH MEMBER'S EARNED ACHIEVEMENTS
|--------------------------------------------------------------------------
*/

$achievement_names = [
    'First Workout Completed',
    '5 Workouts Completed',
    '10 Workouts Completed',
    'Consistent Goal Completion'
];

$placeholders = implode(
    ',',
    array_fill(0, count($achievement_names), '?')
);

$stmt = $pdo->prepare("
    SELECT achievement_name, description, achieved_at
    FROM achievements
    WHERE member_id = ?
    AND achievement_name IN ($placeholders)
    ORDER BY achieved_at DESC, id DESC
");

$stmt->execute(array_merge([$member_id], $achievement_names));

$achievements = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_achievements = count($achievements);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Achievements | FitSphere</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        /* Achievements Page */

        .achievements-page .main {
            min-width: 0;
        }

        .achievements-page .achievement-summary {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }

        .achievements-page .achievement-summary .card {
            min-width: 0;
        }

        .achievements-page .achievement-section {
            padding: 24px;
        }

        .achievements-page .achievement-list {
            display: flex;
            flex-direction: column;
            gap: 0;
        }

        .achievements-page .achievement-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 20px 4px;
            border-bottom: 1px solid #eee9e1;
        }

        .achievements-page .achievement-item:last-child {
            border-bottom: none;
        }

        .achievements-page .achievement-info {
            min-width: 0;
        }

        .achievements-page .achievement-title {
            font-size: 16px;
            font-weight: 600;
            color: #292929;
            margin-bottom: 7px;
        }

        .achievements-page .achievement-description {
            font-size: 13px;
            color: #77716a;
            line-height: 1.6;
        }

        .achievements-page .achievement-date {
            flex-shrink: 0;
            font-size: 12px;
            color: #77716a;
            text-align: right;
        }

        .achievements-page .empty-achievements {
            text-align: center;
            padding: 45px 20px;
            color: #77716a;
            line-height: 1.7;
        }

        .achievements-page .empty-achievements h3 {
            color: #292929;
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .achievements-page .page-description {
            color: #77716a;
            font-size: 13px;
            margin-top: 6px;
        }

        @media (max-width: 900px) {
            .achievements-page .achievement-summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .achievements-page .main {
                padding: 22px 16px;
            }

            .achievements-page .achievement-summary {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .achievements-page .achievement-section {
                padding: 18px;
            }

            .achievements-page .achievement-item {
                align-items: flex-start;
                flex-direction: column;
                gap: 8px;
            }

            .achievements-page .achievement-date {
                text-align: left;
            }
        }
    </style>
</head>

<body class="dash-body achievements-page">

<?php include __DIR__ . '/../includes/member_sidebar.php'; ?>

<div class="main">

    <!-- PAGE HEADER -->

    <div class="top-row">

        <div class="greeting">
            <h2>My Achievements</h2>

            <p class="page-description">
                Your completed fitness milestones and accomplishments.
            </p>
        </div>

        <div class="avatar">
            <?= e(strtoupper(substr($member['full_name'], 0, 1))); ?>
        </div>

    </div>


    <!-- SUMMARY CARDS -->

    <div class="achievement-summary">

        <div class="card">
            <div class="label">Achievements Earned</div>

            <div class="value">
                <?= $total_achievements; ?>
            </div>
        </div>


        <div class="card">
            <div class="label">Completed Workouts</div>

            <div class="value">
                <?= $total_completed_workouts; ?>
            </div>
        </div>


        <div class="card">
            <div class="label">Days with Completed Goals</div>

            <div class="value">
                <?= $total_completed_days; ?>
            </div>
        </div>

    </div>


    <!-- EARNED ACHIEVEMENTS -->

    <div class="panel achievement-section">

        <h3>Earned Achievements</h3>

        <p class="page-description">
            Achievements are automatically recorded when you complete
            your assigned workouts.
        </p>


        <?php if (!empty($achievements)): ?>

            <div class="achievement-list">

                <?php foreach ($achievements as $achievement): ?>

                    <div class="achievement-item">

                        <div class="achievement-info">

                            <div class="achievement-title">
                                <?= e($achievement['achievement_name']); ?>
                            </div>

                            <div class="achievement-description">
                                <?= e($achievement['description']); ?>
                            </div>

                        </div>

                        <div class="achievement-date">

                            <?php if (!empty($achievement['achieved_at'])): ?>

                                Achieved on
                                <?= date(
                                    'd M Y',
                                    strtotime($achievement['achieved_at'])
                                ); ?>

                            <?php else: ?>

                                Date unavailable

                            <?php endif; ?>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="empty-achievements">

                <h3>No achievements yet</h3>

                <p>
                    Your achievements will appear here as you complete
                    your assigned workouts.
                </p>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>