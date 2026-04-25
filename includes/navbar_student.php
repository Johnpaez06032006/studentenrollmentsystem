<?php
$un = htmlspecialchars($_SESSION['username'] ?? 'Student');
$initials = strtoupper(substr($un, 0, 1));
?>
<nav class="sidebar">
  <div class="sidebar-logo">
    <h2>Student Enrollment System</h2>
    <span>Student Portal</span>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Portal</div>
    <a href="<?= $root ?>student/dashboard.php" class="nav-link">
      <span class="icon"></span> Dashboard
    </a>
    <a href="<?= $root ?>student/enroll.php" class="nav-link">
      <span class="icon"></span> Enroll Now
    </a>
    <a href="<?= $root ?>student/my_subjects.php" class="nav-link">
      <span class="icon"></span> My Subjects
    </a>
    <a href="<?= $root ?>student/schedule.php" class="nav-link">
      <span class="icon"></span> Class Schedule
    </a>
    <a href="<?= $root ?>student/announcements.php" class="nav-link">
      <span class="icon"></span> Announcements
    </a>
  </div>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= $initials ?></div>
      <div>
        <div class="user-name"><?= $un ?></div>
        <div class="user-role">Student</div>
      </div>
    </div>
    <a href="<?= $root ?>auth/logout.php" class="btn-logout">
      <span></span> Logout
    </a>
  </div>
</nav>
