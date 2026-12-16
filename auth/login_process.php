<?php
session_start();
require_once '../includes/db.php';

$role     = $_POST['role'] ?? 'member';
$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

if (empty($username) || empty($password)) {
    header("Location: login.php?error=1&role=" . urlencode($role));
    exit();
}

$stmt = $pdo->prepare("SELECT id, username, password, role FROM users WHERE username = ? AND role = ?");
$stmt->execute([$username, $role]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];

    switch ($user['role']) {
        case 'admin':   header('Location: ../admin/dashboard.php'); break;
        case 'trainer': header('Location: ../trainer/dashboard.php'); break;
        case 'member':  header('Location: ../member/dashboard.php'); break;
    }
    exit();
} else {
    header("Location: login.php?error=1&role=" . urlencode($role));
    exit();
}
?>