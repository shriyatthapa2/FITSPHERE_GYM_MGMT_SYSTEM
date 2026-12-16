<?php
require_once __DIR__ . '/../includes/trainer_init.php';
$active = 'feedback';

if (!function_exists('e')) {
    function e($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}

$error = '';
$formText = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    $selected &&
    ($_POST['action'] ?? '') === 'save_feedback'
) {
    $sid  = (int)$selected['id'];
    $text = trim($_POST['feedback'] ?? '');
    $formText = $text;

    if ((int)($_POST['member_id'] ?? 0) !== $sid) {
        $error = "Invalid member selected.";
    } elseif ($text === '') {
        $error = "Write some feedback before saving.";
    } elseif (mb_strlen($text) > 1000) {
        $error = "Feedback is too long (1000 characters max).";
    }

    if ($error === '') {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO trainer_feedback
                (member_id, trainer_id, feedback, created_at)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $sid,
                $trainer_id,
                $text,
                date('Y-m-d H:i:s')
            ]);

            header(
                "Location: feedback.php?member=" . $sid . "&saved=1"
            );
            exit();

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = "Could not save the feedback. Please try again.";
        }
    }
}

$saved = isset($_GET['saved']);

$feedbacks = [];

if ($selected) {
    $stmt = $pdo->prepare("
        SELECT *
        FROM trainer_feedback
        WHERE member_id = ?
        ORDER BY created_at DESC, id DESC
    ");

    $stmt->execute([(int)$selected['id']]);
    $feedbacks = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Trainer Feedback - FitSphere</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dash-body">

<?php include __DIR__ . '/../includes/trainer_sidebar.php'; ?>

<div class="main">

    <!-- Standard FitSphere page heading -->
    <div class="top-row">
        <div class="greeting">
            <h1>Trainer Feedback</h1>
            <p>Give feedback and progress notes to your assigned members.</p>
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

        <form
            method="get"
            action="feedback.php"
            class="picker"
        >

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
                Feedback is saved to this member only
            </span>

        </form>

        <?php if ($error): ?>

            <div class="alert-msg alert-error">
                <?php echo e($error); ?>
            </div>

        <?php endif; ?>

        <?php if ($saved): ?>

            <div class="alert-msg alert-success">
                Feedback saved.
            </div>

        <?php endif; ?>

        <div class="panel">

            <h3>
                New Feedback for <?php echo e($selected['full_name']); ?>
            </h3>

            <form
                method="post"
                action="feedback.php?member=<?php echo (int)$selected['id']; ?>"
                class="tf"
            >

                <input
                    type="hidden"
                    name="action"
                    value="save_feedback"
                >

                <input
                    type="hidden"
                    name="member_id"
                    value="<?php echo (int)$selected['id']; ?>"
                >

                <div class="field">

                    <label>Feedback</label>

                    <textarea
                        name="feedback"
                        class="tf-textarea-lg"
                        maxlength="1000"
                        placeholder="Write progress notes or encouragement for this member"
                        required
                    ><?php echo e($formText); ?></textarea>

                </div>

                <div class="tf-actions">

                    <button
                        type="submit"
                        class="action-btn"
                    >
                        Save Feedback
                    </button>

                </div>

            </form>

        </div>

        <div class="panel">

            <h3>Previous Feedback</h3>

            <?php if (count($feedbacks) > 0): ?>

                <div class="fb-list">

                    <?php foreach ($feedbacks as $f): ?>

                        <div class="fb-item">

                            <p>
                                <?php echo e($f['feedback']); ?>
                            </p>

                            <div class="fb-meta">
                                <?php
                                echo date(
                                    'M j, Y',
                                    strtotime($f['created_at'])
                                );
                                ?>
                            </div>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p class="empty-text">
                    No feedback given yet for this member.
                </p>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

</body>
</html>