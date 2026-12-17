<?php
session_start();
require_once '../includes/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

$error = '';

$equipment_options = [
    'Cardio' => [
        'Treadmill',
        'Exercise Bike',
        'Elliptical Machine',
        'Rowing Machine',
        'Stair Climber'
    ],
    'Strength Equipment' => [
        'Dumbbells',
        'Barbells',
        'Weight Plates',
        'Bench Press',
        'Squat Rack',
        'Cable Machine',
        'Leg Press Machine',
        'Lat Pulldown Machine',
        'Chest Press Machine'
    ],
    'Other' => [
        'Kettlebells',
        'Yoga Mats',
        'Resistance Bands',
        'Exercise Balls',
        'Skipping Ropes'
    ]
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_equipment') {
        $selected = $_POST['equipment'] ?? [];
        $quantities = $_POST['quantity'] ?? [];

        if (!is_array($selected) || empty($selected)) {
            $error = "Please select at least one equipment item.";
        } else {
            $allowed = [];

            foreach ($equipment_options as $category => $items) {
                foreach ($items as $item) {
                    $allowed[$item] = $category;
                }
            }

            $valid_items = [];
            $invalid = false;

            foreach ($selected as $name) {
                if (!is_string($name) || !isset($allowed[$name])) {
                    $invalid = true;
                    break;
                }

                $qty = filter_var(
                    $quantities[$name] ?? null,
                    FILTER_VALIDATE_INT,
                    ['options' => ['min_range' => 1]]
                );

                if ($qty === false) {
                    $invalid = true;
                    break;
                }

                $valid_items[] = [
                    'name' => $name,
                    'category' => $allowed[$name],
                    'quantity' => $qty
                ];
            }

            if ($invalid) {
                $error = "Please select valid equipment and enter a quantity of at least 1.";
            } else {
                try {
                    $pdo->beginTransaction();

                    foreach ($valid_items as $item) {
                        $check = $pdo->prepare(
                            "SELECT id FROM equipment
                             WHERE equipment_name = ? AND category = ?
                             LIMIT 1"
                        );

                        $check->execute([
                            $item['name'],
                            $item['category']
                        ]);

                        $existing_id = $check->fetchColumn();

                        if ($existing_id) {
                            $update = $pdo->prepare(
                                "UPDATE equipment
                                 SET quantity = ?
                                 WHERE id = ?"
                            );

                            $update->execute([
                                $item['quantity'],
                                $existing_id
                            ]);
                        } else {
                            $insert = $pdo->prepare(
                                "INSERT INTO equipment
                                 (equipment_name, category, quantity, status)
                                 VALUES (?, ?, ?, 'Available')"
                            );

                            $insert->execute([
                                $item['name'],
                                $item['category'],
                                $item['quantity']
                            ]);
                        }
                    }

                    $pdo->commit();

                    header("Location: equipment.php?msg=saved");
                    exit();

                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    $error = "Unable to save equipment. Please try again.";
                }
            }
        }
    }

    if ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);

        $stmt = $pdo->prepare(
            "SELECT status FROM equipment WHERE id = ?"
        );
        $stmt->execute([$id]);

        $current = $stmt->fetchColumn();

        if ($current === 'Available') {
            $pdo->prepare(
                "UPDATE equipment
                 SET status = 'Under Maintenance'
                 WHERE id = ?"
            )->execute([$id]);

        } elseif ($current === 'Under Maintenance') {
            $pdo->prepare(
                "UPDATE equipment
                 SET status = 'Available',
                     last_maintenance = CURDATE()
                 WHERE id = ?"
            )->execute([$id]);
        }

        header("Location: equipment.php?msg=updated");
        exit();
    }

    if ($action === 'remove') {
        $pdo->prepare(
            "DELETE FROM equipment WHERE id = ?"
        )->execute([(int)($_POST['id'] ?? 0)]);

        header("Location: equipment.php?msg=removed");
        exit();
    }
}

$equipment = $pdo->query(
    "SELECT * FROM equipment ORDER BY category, equipment_name"
)->fetchAll();

$total = 0;
$available = 0;
$maintenance = 0;

foreach ($equipment as $item) {
    $qty = (int)$item['quantity'];

    $total += $qty;

    if ($item['status'] === 'Available') {
        $available += $qty;
    } else {
        $maintenance += $qty;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>FitSphere — Equipment</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="dash-body equipment-admin-page">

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

    <a href="register_member.php" class="nav-item">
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

    <a href="equipment.php" class="nav-item active">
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
            <h1>Equipment</h1>
            <p>Manage gym equipment and keep its availability up to date.</p>
        </div>

        <div class="avatar">A</div>
    </div>

    <?php
    $msgs = [
        'saved' => 'Equipment saved successfully.',
        'updated' => 'Equipment status updated.',
        'removed' => 'Equipment removed successfully.'
    ];
    ?>

    <?php if (isset($msgs[$_GET['msg'] ?? ''])): ?>
        <div class="alert-msg alert-success">
            <?php echo htmlspecialchars($msgs[$_GET['msg']]); ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-msg alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="cards-row equipment-summary">

        <div class="card">
            <div class="label">Total Equipment Units</div>
            <div class="value">
                <?php echo $total; ?>
            </div>
        </div>

        <div class="card">
            <div class="label">Available Units</div>
            <div class="value" style="color:#166534;">
                <?php echo $available; ?>
            </div>
        </div>

        <div class="card">
            <div class="label">Under Maintenance</div>
            <div class="value" style="color:#92400e;">
                <?php echo $maintenance; ?>
            </div>
        </div>

    </div>

    <div class="panel equipment-select-panel">

        <div class="equipment-heading">
            <div>
                <h3>Select Gym Equipment</h3>
                <p>Select the equipment available in your gym and enter its quantity.</p>
            </div>
        </div>

        <form method="POST" id="equipmentForm">

            <input type="hidden" name="action" value="save_equipment">

            <?php foreach ($equipment_options as $category => $items): ?>

                <div class="equipment-category">

                    <h4>
                        <?php echo htmlspecialchars($category); ?>
                    </h4>

                    <div class="equipment-option-grid">

                        <?php foreach ($items as $name): ?>

                            <div class="equipment-option">

                                <label class="equipment-check">

                                    <input
                                        type="checkbox"
                                        name="equipment[]"
                                        value="<?php echo htmlspecialchars($name); ?>"
                                        class="equipment-checkbox"
                                    >

                                    <span>
                                        <?php echo htmlspecialchars($name); ?>
                                    </span>

                                </label>

                                <div class="equipment-quantity">

                                    <label>Quantity</label>

                                    <input
                                        type="number"
                                        name="quantity[<?php echo htmlspecialchars($name); ?>]"
                                        min="1"
                                        value=""
                                        disabled
                                        class="equipment-qty-input"
                                    >

                                </div>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endforeach; ?>

            <div class="equipment-save-row">

                <button type="submit" class="register-btn">
                    Save Equipment
                </button>

            </div>

        </form>

    </div>

    <div class="panel equipment-list-panel">

        <h3>Equipment Management</h3>

        <?php if (count($equipment) > 0): ?>

            <div class="equipment-table-wrap">

                <table class="att-table">

                    <thead>
                        <tr>
                            <th>Equipment</th>
                            <th>Category</th>
                            <th>Quantity</th>
                            <th>Availability</th>
                            <th>Last Maintenance</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($equipment as $e): ?>

                            <?php $ok = $e['status'] === 'Available'; ?>

                            <tr>

                                <td>
                                    <?php echo htmlspecialchars($e['equipment_name']); ?>
                                </td>

                                <td>
                                    <?php echo htmlspecialchars($e['category']); ?>
                                </td>

                                <td>
                                    <?php echo (int)$e['quantity']; ?>
                                </td>

                                <td>
                                    <span class="badge <?php echo $ok ? 'done' : 'pending'; ?>">
                                        <?php echo $ok ? 'Available' : 'Under Maintenance'; ?>
                                    </span>
                                </td>

                                <td>
                                    <?php
                                    echo $e['last_maintenance']
                                        ? date('M j, Y', strtotime($e['last_maintenance']))
                                        : '—';
                                    ?>
                                </td>

                                <td>

                                    <div class="equipment-actions">

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="toggle"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php echo (int)$e['id']; ?>"
                                            >

                                            <button type="submit" class="link-btn purple">
                                                <?php echo $ok ? 'Send to maintenance' : 'Mark available'; ?>
                                            </button>

                                        </form>

                                        <form
                                            method="POST"
                                            onsubmit="return confirm('Remove this equipment?');"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="remove"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?php echo (int)$e['id']; ?>"
                                            >

                                            <button type="submit" class="link-btn red">
                                                Remove
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <p class="empty-text">
                No equipment added yet.
            </p>

        <?php endif; ?>

    </div>

</div>

<script>
document.querySelectorAll('.equipment-checkbox').forEach(function (checkbox) {

    checkbox.addEventListener('change', function () {

        const option = this.closest('.equipment-option');
        const quantity = option.querySelector('.equipment-qty-input');

        quantity.disabled = !this.checked;

        if (this.checked && (!quantity.value || Number(quantity.value) < 1)) {
            quantity.value = 1;
        }

        if (!this.checked) {
            quantity.value = '';
        }

    });

});
</script>

</body>
</html>