<?php
$active = $active ?? '';
$q = (isset($selected) && $selected) ? '?member=' . (int)$selected['id'] : '';   // keeps the chosen member when switching pages
?>
<div class="sidebar">
  <div class="sidebar-logo-wrap">
    <div class="logo-mark">
      <span class="bar bar-1"></span><span class="bar bar-2"></span>
      <div class="logo-box">FS</div>
      <span class="bar bar-3"></span><span class="bar bar-4"></span>
      <span class="brand-word">FITSPHERE</span>
    </div>
    <div class="brand-underline"></div>
  </div>

  <a href="dashboard.php" class="nav-item <?php echo $active === 'dashboard' ? 'active' : ''; ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
    Dashboard
  </a>
  <a href="members.php<?php echo $q; ?>" class="nav-item <?php echo $active === 'members' ? 'active' : ''; ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
    My Members
  </a>
  <a href="workout_plans.php<?php echo $q; ?>" class="nav-item <?php echo $active === 'workout' ? 'active' : ''; ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="M9 12h6M9 16h4"/></svg>
    Workout Plans
  </a>
  <a href="diet_plans.php<?php echo $q; ?>" class="nav-item <?php echo $active === 'diet' ? 'active' : ''; ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7 3v18"></path><path d="M4 3v7a3 3 0 0 0 3 3 3 3 0 0 0 3-3V3"></path><path d="M18 3c-1.5 0-3 1.5-3 4.5S16.5 12 18 12v9"></path></svg>
    Diet Plans
  </a>
  <a href="feedback.php<?php echo $q; ?>" class="nav-item <?php echo $active === 'feedback' ? 'active' : ''; ?>">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
    Feedback
  </a>

  <a href="../auth/logout.php" class="logout-item">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
    Logout
  </a>
</div>