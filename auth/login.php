<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FitSphere — Login</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="login-left">
    <div>
        <div class="logo-mark">
            <span class="bar bar-1"></span><span class="bar bar-2"></span>
            <div class="logo-box">FS</div>
            <span class="bar bar-3"></span><span class="bar bar-4"></span>
            <span class="brand-word">FITSPHERE</span>
        </div>
        <div class="brand-underline"></div>
    </div>
    <h1 class="hero-text">Be<br>Stronger<br>Than<br>Your <br>Excuses<br></h1>
    <div class="left-bottom">DISCIPLINE TODAY. &nbsp;|&nbsp; STRENGTH TOMORROW.</div>
</div>

<div class="login-right">
    <div class="form-wrap">
        <h2 class="welcome-text">WELCOME <span>BACK</span></h2>
        <p class="welcome-sub">Log in to continue your fitness journey.</p>

        <?php if (isset($_GET['error'])): ?>
            <div class="alert-msg alert-error">Invalid ID or password. Please try again.</div>
        <?php endif; ?>

        <div class="role-tabs">
            <a href="?role=member" class="tab-btn <?php if(($_GET['role'] ?? 'member')=='member') echo 'tab-active'; ?>">MEMBER</a>
            <a href="?role=trainer" class="tab-btn <?php if(($_GET['role'] ?? '')=='trainer') echo 'tab-active'; ?>">TRAINER</a>
            <a href="?role=admin" class="tab-btn <?php if(($_GET['role'] ?? '')=='admin') echo 'tab-active'; ?>">ADMIN</a>
        </div>

        <form action="login_process.php" method="POST">
            <input type="hidden" name="role" value="<?php echo htmlspecialchars($_GET['role'] ?? 'member'); ?>">
            <input type="text" name="username" placeholder="<?php echo (($_GET['role'] ?? 'member') == 'admin') ? 'Admin ID' : ((($_GET['role'] ?? '') == 'trainer') ? 'Trainer ID' : 'Member ID'); ?>" required>
            <input type="password" name="password" placeholder="Password" required>
            <div class="options-row">
                <label><input type="checkbox" name="remember"> Remember me</label>
                <a href="#">Forgot Password?</a>
            </div>
            <button type="submit" class="login-btn">LOG IN &rarr;</button>
        </form>
    </div>
</div>

</body>
</html>