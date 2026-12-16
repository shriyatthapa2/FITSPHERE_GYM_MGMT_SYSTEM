<?php
require_once __DIR__ . '/../includes/trainer_init.php';
$active = 'workout';

if (!function_exists('e')) {
    function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}

$weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];
$blankEx  = ['name' => '', 'sets' => '', 'reps' => '', 'rest' => '', 'note' => ''];

function validate_workout(array $days, array $weekdays): string {
    if (!$days) return "Add at least one workout day before saving.";
    $seen = [];

    foreach ($days as $i => $d) {
        $label = $d['day'] !== '' ? $d['day'] : 'Day block ' . ($i + 1);

        if (!in_array($d['day'], $weekdays, true))
            return "$label: please choose a weekday.";

        if (isset($seen[$d['day']]))
            return "{$d['day']} is used twice — each weekday can appear only once.";

        $seen[$d['day']] = true;

        if ($d['focus'] === '' || mb_strlen($d['focus']) > 100)
            return "$label: enter a workout focus (up to 100 characters).";

        if (mb_strlen($d['notes']) > 500)
            return "$label: the trainer's note is too long (500 characters max).";

        if (!$d['ex'])
            return "$label: add at least one exercise.";

        foreach ($d['ex'] as $x) {
            if ($x['name'] === '' || mb_strlen($x['name']) > 100)
                return "$label: every exercise needs a name (up to 100 characters).";

            if (!ctype_digit($x['sets']) || (int)$x['sets'] < 1 || (int)$x['sets'] > 20)
                return "$label — {$x['name']}: sets must be a whole number from 1 to 20.";

            if (!ctype_digit($x['reps']) || (int)$x['reps'] < 1 || (int)$x['reps'] > 100)
                return "$label — {$x['name']}: reps must be a whole number from 1 to 100.";

            if (
                $x['rest'] !== '' &&
                (!ctype_digit($x['rest']) || (int)$x['rest'] > 600)
            )
                return "$label — {$x['name']}: rest must be 0 to 600 seconds, or left blank.";

            if (mb_strlen($x['note']) > 255)
                return "$label — {$x['name']}: instructions are too long (255 characters max).";
        }
    }

    return '';
}

$error = '';
$formDays = null;

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $selected &&
    ($_POST['action'] ?? '') === 'save_workout'
) {
    $sid = (int)$selected['id'];

    $clean = [];

    foreach (($_POST['days'] ?? []) as $d) {
        if (!is_array($d)) continue;

        $exs = [];

        foreach (($d['ex'] ?? []) as $x) {
            if (!is_array($x)) continue;

            $row = [
                'name' => trim($x['name'] ?? ''),
                'sets' => trim($x['sets'] ?? ''),
                'reps' => trim($x['reps'] ?? ''),
                'rest' => trim($x['rest'] ?? ''),
                'note' => trim($x['note'] ?? '')
            ];

            if ($row === $blankEx) continue;

            $exs[] = $row;
        }

        $blk = [
            'day' => trim($d['day'] ?? ''),
            'focus' => trim($d['focus'] ?? ''),
            'notes' => trim($d['notes'] ?? ''),
            'ex' => $exs
        ];

        if (
            $blk['day'] === '' &&
            $blk['focus'] === '' &&
            $blk['notes'] === '' &&
            !$exs
        ) {
            continue;
        }

        $clean[] = $blk;
    }

    $error = validate_workout($clean, $weekdays);

    // Security: the posted member must be the assigned member we actually selected
    if ($error === '' && (int)($_POST['member_id'] ?? 0) !== $sid) {
        $error = "Invalid member selected.";
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            // 1. Remember old completion status so a re-save doesn't reset progress
            $old = [];

            $q = $pdo->prepare("
                SELECT
                    p.day_name,
                    e.exercise_name,
                    e.status,
                    e.completed_at
                FROM workout_exercises e
                JOIN workout_plans p ON p.id = e.workout_plan_id
                WHERE p.member_id = ?
            ");

            $q->execute([$sid]);

            foreach ($q->fetchAll() as $r) {
                $old[
                    $r['day_name'] . '|' . mb_strtolower($r['exercise_name'])
                ] = $r;
            }

            // 2. Replace the old plan
            // workout_exercises rows go with it via ON DELETE CASCADE
            $pdo->prepare("
                DELETE FROM workout_plans
                WHERE member_id = ?
            ")->execute([$sid]);

            $insPlan = $pdo->prepare("
                INSERT INTO workout_plans
                (member_id, trainer_id, day_name, workout_name, notes)
                VALUES (?, ?, ?, ?, ?)
            ");

            $insEx = $pdo->prepare("
                INSERT INTO workout_exercises
                (
                    workout_plan_id,
                    exercise_name,
                    sets,
                    reps,
                    rest_seconds,
                    instructions,
                    status,
                    completed_at
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            // 3. Save each day and its exercises
            foreach ($clean as $d) {
                $insPlan->execute([
                    $sid,
                    $trainer_id,
                    $d['day'],
                    $d['focus'],
                    $d['notes'] !== '' ? $d['notes'] : null
                ]);

                $planId = (int)$pdo->lastInsertId();

                foreach ($d['ex'] as $x) {
                    $key = $d['day'] . '|' . mb_strtolower($x['name']);

                    $status = 'Pending';
                    $doneAt = null;

                    if (isset($old[$key])) {
                        // Same day + same exercise name: keep status
                        $status = $old[$key]['status'];
                        $doneAt = $old[$key]['completed_at'];
                    }

                    $insEx->execute([
                        $planId,
                        $x['name'],
                        (int)$x['sets'],
                        (int)$x['reps'],
                        $x['rest'] !== '' ? (int)$x['rest'] : null,
                        $x['note'] !== '' ? $x['note'] : null,
                        $status,
                        $doneAt
                    ]);
                }
            }

            $pdo->commit();

            header(
                "Location: workout_plans.php?member=" . $sid . "&saved=1"
            );
            exit();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $error = "Could not save the workout plan. Please try again.";
        }
    }

    // Validation/DB failed:
    // show what the trainer typed, not the old saved plan
    $formDays = $clean;
}

$saved = isset($_GET['saved']);

// Load the saved plan for the selected member
// only if we're not re-showing a failed form
if ($selected && $formDays === null) {
    $formDays = [];

    $q = $pdo->prepare("
        SELECT *
        FROM workout_plans
        WHERE member_id = ?
        ORDER BY FIELD(
            day_name,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        )
    ");

    $q->execute([(int)$selected['id']]);

    $qe = $pdo->prepare("
        SELECT *
        FROM workout_exercises
        WHERE workout_plan_id = ?
        ORDER BY id
    ");

    foreach ($q->fetchAll() as $p) {
        $qe->execute([$p['id']]);

        $exs = [];

        foreach ($qe->fetchAll() as $e) {
            $exs[] = [
                'name' => $e['exercise_name'],
                'sets' => (string)$e['sets'],
                'reps' => (string)$e['reps'],
                'rest' => $e['rest_seconds'] === null
                    ? ''
                    : (string)$e['rest_seconds'],
                'note' => (string)($e['instructions'] ?? '')
            ];
        }

        $formDays[] = [
            'day' => $p['day_name'],
            'focus' => $p['workout_name'],
            'notes' => (string)($p['notes'] ?? ''),
            'ex' => $exs
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Workout Plans - FitSphere</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dash-body">

<?php include __DIR__ . '/../includes/trainer_sidebar.php'; ?>

<div class="main">

    <!-- Standard FitSphere page heading -->
    <div class="top-row">
        <div class="greeting">
            <h1>Workout Plans</h1>
            <p>Create and manage workout plans for your assigned members.</p>
        </div>
    </div>

    <?php if (!$members): ?>

        <div class="panel">
            <p class="empty-text">
                No members are assigned to you yet.
                Ask the admin to assign members.
            </p>
        </div>

    <?php else: ?>

        <form method="get" action="workout_plans.php" class="picker">

            <label for="member">Select Member</label>

            <select
                name="member"
                id="member"
                onchange="this.form.submit()"
            >
                <?php foreach ($members as $m): ?>

                    <option
                        value="<?php echo (int)$m['id']; ?>"
                        <?php echo (int)$m['id'] === (int)$selected['id']
                            ? 'selected'
                            : ''; ?>
                    >
                        <?php echo e($m['full_name']); ?>
                        (<?php echo e($m['member_code']); ?>)
                    </option>

                <?php endforeach; ?>
            </select>

            <span class="meta">
                Unsaved changes are lost when you switch member
            </span>

        </form>

        <?php if ($error): ?>

            <div class="alert-msg alert-error">
                <?php echo e($error); ?>
            </div>

        <?php endif; ?>

        <?php if ($saved): ?>

            <div class="alert-msg alert-success">
                Workout plan saved successfully.
            </div>

        <?php endif; ?>

        <div class="panel">

            <h3>
                Plan for <?php echo e($selected['full_name']); ?>
            </h3>

            <p class="hint">
                Add one block per workout day. Each weekday can be used once.
                Members can only mark today's exercises as completed.
            </p>

            <form
                method="post"
                action="workout_plans.php?member=<?php echo (int)$selected['id']; ?>"
                class="tf"
                id="workoutForm"
            >

                <input
                    type="hidden"
                    name="action"
                    value="save_workout"
                >

                <input
                    type="hidden"
                    name="member_id"
                    value="<?php echo (int)$selected['id']; ?>"
                >

                <div id="daysContainer"></div>

                <div class="tf-actions">

                    <button
                        type="button"
                        class="action-btn"
                        onclick="addDay()"
                    >
                        + Add Workout Day
                    </button>

                    <button
                        type="submit"
                        class="action-btn"
                    >
                        Save Workout Plan
                    </button>

                </div>

            </form>
        </div>

        <script>
            var WEEKDAYS = <?php echo json_encode($weekdays); ?>;

            var INITIAL = <?php
                echo json_encode(
                    $formDays ?? [],
                    JSON_HEX_TAG |
                    JSON_HEX_AMP |
                    JSON_HEX_APOS |
                    JSON_HEX_QUOT
                );
            ?>;

            var dayCounter = 0;

            function field(labelText, control) {
                var wrap = document.createElement('div');
                wrap.className = 'field';

                var lb = document.createElement('label');
                lb.textContent = labelText;

                wrap.appendChild(lb);
                wrap.appendChild(control);

                return wrap;
            }

            function input(type, name, value, placeholder) {
                var i = document.createElement('input');

                i.type = type;
                i.name = name;
                i.value = value || '';

                if (placeholder) {
                    i.placeholder = placeholder;
                }

                if (type === 'number') {
                    i.min = '0';
                }

                return i;
            }

            function addExercise(dayBox, dayIndex, data) {
                data = data || {
                    name: '',
                    sets: '',
                    reps: '',
                    rest: '',
                    note: ''
                };

                var list = dayBox.querySelector('.ex-list');

                var exIndex = parseInt(
                    dayBox.dataset.exCount || '0',
                    10
                );

                dayBox.dataset.exCount = exIndex + 1;

                var base =
                    'days[' +
                    dayIndex +
                    '][ex][' +
                    exIndex +
                    ']';

                var row = document.createElement('div');
                row.className = 'tf-ex-row';

                row.appendChild(
                    input(
                        'text',
                        base + '[name]',
                        data.name,
                        'e.g. Bench Press'
                    )
                );

                row.appendChild(
                    input(
                        'number',
                        base + '[sets]',
                        data.sets,
                        '3'
                    )
                );

                row.appendChild(
                    input(
                        'number',
                        base + '[reps]',
                        data.reps,
                        '12'
                    )
                );

                row.appendChild(
                    input(
                        'number',
                        base + '[rest]',
                        data.rest,
                        '60'
                    )
                );

                row.appendChild(
                    input(
                        'text',
                        base + '[note]',
                        data.note,
                        'Optional instructions'
                    )
                );

                var rm = document.createElement('button');

                rm.type = 'button';
                rm.className = 'action-btn';
                rm.textContent = 'Remove';

                rm.onclick = function () {
                    row.remove();
                };

                row.appendChild(rm);

                list.appendChild(row);
            }

            function addDay(data) {
                data = data || {
                    day: '',
                    focus: '',
                    notes: '',
                    ex: []
                };

                var idx = dayCounter++;

                var box = document.createElement('div');
                box.className = 'tf-block';

                var head = document.createElement('div');
                head.className = 'tf-block-head';

                var sel = document.createElement('select');

                sel.name = 'days[' + idx + '][day]';

                var o0 = document.createElement('option');

                o0.value = '';
                o0.textContent = 'Choose weekday';

                sel.appendChild(o0);

                WEEKDAYS.forEach(function (w) {

                    var o = document.createElement('option');

                    o.value = w;
                    o.textContent = w;

                    if (w === data.day) {
                        o.selected = true;
                    }

                    sel.appendChild(o);
                });

                head.appendChild(
                    field('Weekday', sel)
                );

                head.appendChild(
                    field(
                        'Workout focus',
                        input(
                            'text',
                            'days[' + idx + '][focus]',
                            data.focus,
                            'e.g. Chest & Triceps'
                        )
                    )
                );

                box.appendChild(head);

                var ta = document.createElement('textarea');

                ta.name = 'days[' + idx + '][notes]';
                ta.placeholder =
                    'Optional note for the member (max 500 characters)';
                ta.value = data.notes || '';

                var noteField = field(
                    'Trainer note',
                    ta
                );

                noteField.style.marginBottom = '14px';

                box.appendChild(noteField);

                var heads = document.createElement('div');

                heads.className = 'tf-ex-head';

                [
                    'Exercise',
                    'Sets',
                    'Reps',
                    'Rest (s)',
                    'Instructions',
                    ''
                ].forEach(function (t) {

                    var s = document.createElement('span');

                    s.textContent = t;

                    heads.appendChild(s);
                });

                box.appendChild(heads);

                var list = document.createElement('div');

                list.className = 'ex-list';

                box.appendChild(list);

                var actions = document.createElement('div');

                actions.className = 'tf-actions';

                var addBtn = document.createElement('button');

                addBtn.type = 'button';
                addBtn.className = 'action-btn';
                addBtn.textContent = '+ Add Exercise';

                addBtn.onclick = function () {
                    addExercise(box, idx);
                };

                var rmDay = document.createElement('button');

                rmDay.type = 'button';
                rmDay.className = 'action-btn';
                rmDay.textContent = 'Remove this day';

                rmDay.onclick = function () {
                    box.remove();
                };

                actions.appendChild(addBtn);
                actions.appendChild(rmDay);

                box.appendChild(actions);

                document
                    .getElementById('daysContainer')
                    .appendChild(box);

                var exs =
                    (data.ex && data.ex.length)
                        ? data.ex
                        : [null];

                exs.forEach(function (x) {
                    addExercise(
                        box,
                        idx,
                        x || undefined
                    );
                });
            }

            if (INITIAL.length) {

                INITIAL.forEach(function (d) {
                    addDay(d);
                });

            } else {

                addDay();

            }
        </script>

    <?php endif; ?>

</div>

</body>
</html>