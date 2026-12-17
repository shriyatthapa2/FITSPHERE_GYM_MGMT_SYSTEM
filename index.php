<?php
// FitSphere landing page.  Flow: splash.php -> index.php -> auth/login.php -> dashboard
$loginUrl = 'auth/login.php';
$year     = date('Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>FitSphere - Gym Management &amp; Member Fitness Tracking System</title>
<meta name="description" content="FitSphere is a gym management and member fitness tracking system for members, trainers and gym admins.">
<link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>

<!-- ============ NAVIGATION ============ -->
<header class="nav" id="top">
  <div class="container nav-inner">
    <a href="#home" class="brand" aria-label="FitSphere home">
      <span class="brand-row">
        <span class="logo"><i class="b b1"></i><i class="b b2"></i><span class="logo-box">FS</span><i class="b b2"></i><i class="b b1"></i></span>
        <span class="brand-name">FITSPHERE</span>
      </span>
      <span class="brand-underline"></span>
    </a>

    <button class="menu-toggle" id="menuToggle" aria-label="Open menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>

    <nav class="nav-links" id="navLinks">
      <a href="#home">Home</a>
      <a href="#about">About</a>
      <a href="#features">Features</a>
      <a href="#contact">Contact</a>
      <a href="<?php echo $loginUrl; ?>" class="btn btn-small">Login</a>
    </nav>
  </div>
</header>

<main>

<!-- ============ HERO ============ -->
<section class="hero" id="home" style="background-image:url('assets/image/gym-bg.jpg.jpeg');">
  <div class="container hero-inner">
    <span class="eyebrow">Gym Management &amp; Member Fitness Tracking</span>
    <h1>Transform Your Fitness Journey with <span class="accent">FitSphere.</span></h1>
    <p class="hero-text">One simple system for your gym. Manage members, memberships and attendance, build workout and diet plans, and track every member&rsquo;s progress &mdash; all in one place.</p>
    <div class="hero-actions">
      <a href="<?php echo $loginUrl; ?>" class="btn btn-large">Get Started</a>
      <a href="#features" class="btn btn-large btn-ghost">Explore Features</a>
    </div>
    <ul class="hero-roles">
      <li>Admin</li><li>Trainer</li><li>Member</li>
    </ul>
  </div>
</section>

<!-- ============ ABOUT ============ -->
<section class="section" id="about">
  <div class="container about-grid">
    <div>
      <span class="eyebrow dark">About FitSphere</span>
      <h2>Making gym operations and fitness progress easier to manage</h2>
      <p>FitSphere is a web-based gym management and member fitness tracking system built for a single gym. It replaces paper registers and scattered records with one organised system that the admin, the trainers and the members all use.</p>
      <p>Admins keep members, trainers and memberships in order. Trainers prepare workout and diet plans for the members assigned to them. Members check in, follow their plans and watch their own progress improve.</p>
    </div>
    <div class="about-card">
      <h3>Why FitSphere?</h3>
      <ul class="ticks">
        <li>Separate dashboard for every role</li>
        <li>Trainers see only their assigned members</li>
        <li>Membership expiry shown clearly</li>
        <li>Simulated biometric check-in and check-out</li>
        <li>Automatic BMI and progress charts</li>
        <li>Equipment availability at a glance</li>
      </ul>
    </div>
  </div>
</section>

<!-- ============ FEATURES ============ -->
<section class="section section-alt" id="features">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow dark">Features</span>
      <h2>Everything your gym needs</h2>
      <p>From the front desk to the training floor, FitSphere covers the daily work of a gym.</p>
    </div>

    <div class="cards">
      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <h3>Member Management</h3>
        <p>Register members with height, starting weight and plan, and keep every member&rsquo;s details in one place.</p>
      </article>

      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg></div>
        <h3>Trainer Management</h3>
        <p>Add trainers and assign each member to a trainer, so every trainer works with their own members.</p>
      </article>

      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg></div>
        <h3>Membership Management</h3>
        <p>Basic, Standard and Premium plans with renewal, cancellation and clear expiry information.</p>
      </article>

      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/><polyline points="9 16 11 18 15 14"/></svg></div>
        <h3>Attendance Tracking</h3>
        <p>Members check in and check out with a simulated biometric screen, and the gym keeps a full attendance history.</p>
      </article>

      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><path d="M6 5v14M18 5v14M2 8v8M22 8v8M6 12h12"/></svg></div>
        <h3>Workout Plans</h3>
        <p>Trainers build day-wise plans with sets, reps and rest, and members tick off today&rsquo;s exercises.</p>
      </article>

      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg></div>
        <h3>Diet Plans</h3>
        <p>Meal-by-meal diet plans with goals, timings, calories and trainer notes for each member.</p>
      </article>

      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg></div>
        <h3>BMI &amp; Fitness Progress</h3>
        <p>Members log their weight, BMI is calculated automatically, and progress is shown in simple charts.</p>
      </article>

      <article class="card">
        <div class="icon"><svg viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg></div>
        <h3>Equipment Management</h3>
        <p>Admins keep equipment up to date, and members can see what is available or under maintenance.</p>
      </article>
    </div>
  </div>
</section>

<!-- ============ HOW IT WORKS ============ -->
<section class="section" id="how">
  <div class="container">
    <div class="section-head">
      <span class="eyebrow dark">How It Works</span>
      <h2>One system, three roles</h2>
      <p>Every user signs in and lands on a dashboard made for their role.</p>
    </div>

    <div class="roles">
      <article class="role">
        <span class="step">1</span>
        <h3>Admin</h3>
        <ul>
          <li>Registers members and trainers</li>
          <li>Assigns trainers to members</li>
          <li>Manages memberships and equipment</li>
          <li>Views attendance and progress reports</li>
        </ul>
      </article>

      <article class="role">
        <span class="step">2</span>
        <h3>Trainer</h3>
        <ul>
          <li>Sees the members assigned to them</li>
          <li>Creates workout plans and diet plans</li>
          <li>Follows each member&rsquo;s progress</li>
          <li>Gives feedback to members</li>
        </ul>
      </article>

      <article class="role">
        <span class="step">3</span>
        <h3>Member</h3>
        <ul>
          <li>Checks in and checks out</li>
          <li>Views workout and diet plans</li>
          <li>Logs weight and sees BMI and progress</li>
          <li>Reads feedback and earns achievements</li>
        </ul>
      </article>
    </div>
  </div>
</section>

<!-- ============ CALL TO ACTION ============ -->
<section class="cta">
  <div class="container cta-inner">
    <h2>Ready to get started?</h2>
    <p>Sign in to your FitSphere account and take control of your gym&rsquo;s day, or your own fitness journey.</p>
    <a href="<?php echo $loginUrl; ?>" class="btn btn-large">Login to FitSphere</a>
  </div>
</section>

</main>

<!-- ============ FOOTER ============ -->
<footer class="footer" id="contact">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a href="#home" class="brand">
        <span class="brand-row">
          <span class="logo"><i class="b b1"></i><i class="b b2"></i><span class="logo-box">FS</span><i class="b b2"></i><i class="b b1"></i></span>
          <span class="brand-name">FITSPHERE</span>
        </span>
        <span class="brand-underline"></span>
      </a>
      <p>Gym Management &amp; Member Fitness Tracking System. Track. Train. Transform.</p>
    </div>

    <div>
      <h4>Quick Links</h4>
      <ul>
        <li><a href="#home">Home</a></li>
        <li><a href="#about">About</a></li>
        <li><a href="#features">Features</a></li>
        <li><a href="<?php echo $loginUrl; ?>">Login</a></li>
      </ul>
    </div>

    <div>
      <h4>Contact</h4>
      <ul>
        <li>Location: Nepal</li>
        <li>Email: info@fitsphere.example</li>
        <li>Phone: +977 9842222000</li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container">&copy; <?php echo $year; ?> FitSphere. All rights reserved.</div>
  </div>
</footer>

<script>
  // Mobile menu
  var toggle = document.getElementById('menuToggle');
  var links  = document.getElementById('navLinks');
  toggle.addEventListener('click', function () {
    var open = links.classList.toggle('open');
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  // Close the menu after tapping a link
  links.querySelectorAll('a').forEach(function (a) {
    a.addEventListener('click', function () {
      links.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    });
  });
  // Add a shadow to the navbar after scrolling
  window.addEventListener('scroll', function () {
    document.getElementById('top').classList.toggle('scrolled', window.scrollY > 10);
  });

  // Highlight the menu link of the section that is on screen
  var navAnchors = links.querySelectorAll('a:not(.btn)');
  var spyIds = ['home', 'about', 'features', 'contact'];
  function setActive(id) {
    navAnchors.forEach(function (a) {
      a.classList.toggle('active', a.getAttribute('href') === '#' + id);
    });
  }
  function spy() {
    var y = window.scrollY + 120, current = 'home';
    spyIds.forEach(function (id) {
      var el = document.getElementById(id);
      if (el && el.offsetTop <= y) current = id;
    });
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 4) current = 'contact';
    setActive(current);
  }
  window.addEventListener('scroll', spy);
  navAnchors.forEach(function (a) {
    a.addEventListener('click', function () { setActive(a.getAttribute('href').slice(1)); });
  });
  spy();
</script>
</body>
</html>