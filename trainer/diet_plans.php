<?php
require_once __DIR__ . '/../includes/trainer_init.php';
$active = 'diet';

if (!function_exists('e')) {
    function e($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}

$blankMeal = ['type' => '', 'time' => '', 'calories' => '', 'desc' => ''];

function validate_diet(array $plan, array $meals): string {
    if ($plan['name'] === '' || mb_strlen($plan['name']) > 100)
        return "Enter a diet plan name (up to 100 characters).";

    if (mb_strlen($plan['goal']) > 100)
        return "Goal is too long (100 characters max).";

    if (mb_strlen($plan['notes']) > 2000)
        return "Trainer notes/suggestions are too long (2000 characters max).";

    if (!$meals)
        return "Add at least one meal before saving.";

    foreach ($meals as $i => $m) {
        $label = $m['type'] !== '' ? $m['type'] : 'Meal ' . ($i + 1);

        if ($m['type'] === '' || mb_strlen($m['type']) > 30)
            return "$label: enter a meal type (up to 30 characters), e.g. Breakfast.";

        if ($m['time'] !== '' && mb_strlen($m['time']) > 20)
            return "$label: meal time is invalid.";

        if ($m['calories'] !== '' &&
            (!ctype_digit($m['calories']) || (int)$m['calories'] > 3000))
            return "$label: calories must be a whole number up to 3000, or left blank.";

        if ($m['desc'] === '' || mb_strlen($m['desc']) > 500)
            return "$label: describe what to eat (up to 500 characters).";
    }

    return '';
}

$error = '';
$formPlan = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selected &&
    ($_POST['action'] ?? '') === 'save_diet') {

    $sid = (int)$selected['id'];

    $plan = [
        'name'  => trim($_POST['plan_name'] ?? ''),
        'goal'  => trim($_POST['goal'] ?? ''),
        'notes' => trim($_POST['notes'] ?? ''),
    ];

    $meals = [];

    foreach (($_POST['meals'] ?? []) as $m) {
        if (!is_array($m)) continue;

        $row = [
            'type'     => trim($m['type'] ?? ''),
            'time'     => trim($m['time'] ?? ''),
            'calories' => trim($m['calories'] ?? ''),
            'desc'     => trim($m['desc'] ?? ''),
        ];

        if ($row === $blankMeal) continue;

        $meals[] = $row;
    }

    $error = validate_diet($plan, $meals);

    // Security: verify the selected member
    if ($error === '' && (int)($_POST['member_id'] ?? 0) !== $sid) {
        $error = "Invalid member selected.";
    }

    if ($error === '') {
        try {
            $pdo->beginTransaction();

            // Replace the member's previous diet plan
            $pdo->prepare("DELETE FROM diet_plans WHERE member_id = ?")
                ->execute([$sid]);

            // Save the new diet plan
            $insPlan = $pdo->prepare("
                INSERT INTO diet_plans
                (member_id, trainer_id, plan_name, goal, notes)
                VALUES (?, ?, ?, ?, ?)
            ");

            $insPlan->execute([
                $sid,
                $trainer_id,
                $plan['name'],
                $plan['goal'] !== '' ? $plan['goal'] : null,
                $plan['notes'] !== '' ? $plan['notes'] : null
            ]);

            $planId = (int)$pdo->lastInsertId();

            // Save meals
            $insMeal = $pdo->prepare("
                INSERT INTO diet_meals
                (diet_plan_id, meal_type, meal_time, calories, meal_description)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($meals as $m) {
                $insMeal->execute([
                    $planId,
                    $m['type'],
                    $m['time'] !== '' ? $m['time'] : null,
                    $m['calories'] !== '' ? (int)$m['calories'] : null,
                    $m['desc']
                ]);
            }

            $pdo->commit();

            header("Location: diet_plans.php?member=" . $sid . "&saved=1");
            exit();

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log($e->getMessage());
            $error = "Could not save the diet plan. Please try again.";
        }
    }

    // Preserve entered values if validation or saving fails
    $formPlan = [
        'name'  => $plan['name'],
        'goal'  => $plan['goal'],
        'notes' => $plan['notes'],
        'meals' => $meals
    ];
}

$saved = isset($_GET['saved']) && $_GET['saved'] === '1';

// Always start with an empty form when opening the page.
// Do not load previously saved diet plans into the form.
if ($selected && $formPlan === null) {
    $formPlan = [
        'name'  => '',
        'goal'  => '',
        'notes' => '',
        'meals' => []
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Diet Plans - FitSphere</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dash-body">

<?php include __DIR__ . '/../includes/trainer_sidebar.php'; ?>

<div class="main">

    <div class="top-row">
        <div class="greeting">
            <h1>Diet Plans</h1>
            <p>Create and manage diet plans and meals for your assigned members.</p>
        </div>

        <div class="avatar">
            <?php echo e(strtoupper(substr($trainer['full_name'], 0, 1))); ?>
        </div>
    </div>

    <?php if (!$members): ?>

        <div class="panel">
            <p class="empty-text">
                No members are assigned to you yet. Ask the admin to assign members.
            </p>
        </div>

    <?php elseif ($saved): ?>

        <div class="panel">
            <div class="alert-msg alert-success">
                Diet plan saved successfully for
                <?php echo e($selected['full_name']); ?>.
            </div>

            <div class="tf-actions">
                <a href="diet_plans.php?member=<?php echo (int)$selected['id']; ?>"
                   class="action-btn"
                   style="text-decoration:none;display:inline-block;">
                    Create New Plan
                </a>

                <a href="dashboard.php"
                   class="action-btn navy"
                   style="text-decoration:none;display:inline-block;">
                    Back to Dashboard
                </a>
            </div>
        </div>

    <?php else: ?>

        <form method="get" action="diet_plans.php" class="picker">

            <label for="member">Select Member</label>

            <select name="member" id="member" onchange="this.form.submit()">

                <?php foreach ($members as $m): ?>

                    <option value="<?php echo (int)$m['id']; ?>"
                        <?php echo (int)$m['id'] === (int)$selected['id'] ? 'selected' : ''; ?>>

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

        <div class="panel">

            <h3>Plan for <?php echo e($selected['full_name']); ?></h3>

            <p class="hint">
                Add the plan details and at least one meal.
                The member sees this under My Fitness → Diet.
            </p>

            <form method="post"
                  action="diet_plans.php?member=<?php echo (int)$selected['id']; ?>"
                  class="tf"
                  id="dietForm">

                <input type="hidden" name="action" value="save_diet">

                <input type="hidden"
                       name="member_id"
                       value="<?php echo (int)$selected['id']; ?>">

                <div class="tf-block">

                    <div class="tf-block-head">

                        <div class="field">
                            <label>Plan Name</label>

                            <input type="text"
                                   name="plan_name"
                                   value="<?php echo e($formPlan['name']); ?>"
                                   placeholder="e.g. Lean Muscle Diet"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="field">
                            <label>Goal (optional)</label>

                            <input type="text"
                                   name="goal"
                                   value="<?php echo e($formPlan['goal']); ?>"
                                   placeholder="e.g. Fat loss, Muscle gain"
                                   maxlength="100">
                        </div>

                    </div>

                    <div class="field">

                        <label>Trainer Notes / Suggestions (optional)</label>

                        <textarea name="notes"
                                  class="tf-textarea-lg"
                                  placeholder="Any general guidance for the member"
                                  maxlength="2000"><?php echo e($formPlan['notes']); ?></textarea>

                    </div>

                </div>

                <div class="tf-block">

                    <div class="tf-meal-head">
                        <span>Meal Type</span>
                        <span>Time</span>
                        <span>Calories</span>
                        <span>Description</span>
                        <span></span>
                    </div>

                    <div id="mealsContainer"></div>

                    <div class="tf-actions">
                        <button type="button"
                                class="action-btn"
                                onclick="addMeal()">
                            + Add Meal
                        </button>
                    </div>

                </div>

                <div class="tf-actions">
                    <button type="submit" class="action-btn">
                        Save Diet Plan
                    </button>
                </div>

            </form>

        </div>

        <script>

            var INITIAL_MEALS = <?php echo json_encode(
                $formPlan['meals'],
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            ); ?>;

            var mealCounter = 0;

            function mealInput(type, name, value, placeholder) {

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

            function addMeal(data) {

                data = data || {
                    type: '',
                    time: '',
                    calories: '',
                    desc: ''
                };

                var idx = mealCounter++;
                var base = 'meals[' + idx + ']';

                var row = document.createElement('div');
                row.className = 'tf-meal-row';

                row.appendChild(
                    mealInput('text', base + '[type]', data.type, 'e.g. Breakfast')
                );

                row.appendChild(
                    mealInput('time', base + '[time]', data.time)
                );

                row.appendChild(
                    mealInput('number', base + '[calories]', data.calories, 'optional')
                );

                row.appendChild(
                    mealInput('text', base + '[desc]', data.desc, 'What to eat')
                );

                var rm = document.createElement('button');

                rm.type = 'button';
                rm.className = 'action-btn';
                rm.textContent = 'Remove';

                rm.onclick = function () {
                    row.remove();
                };

                row.appendChild(rm);

                document.getElementById('mealsContainer').appendChild(row);
            }

            if (INITIAL_MEALS.length) {

                INITIAL_MEALS.forEach(function (m) {
                    addMeal(m);
                });

            } else {

                // Show one blank meal row for a new plan
                addMeal();

            }

        </script>

    <?php endif; ?>

</div>

</body>
</html>