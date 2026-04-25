<?php
$un = htmlspecialchars($_SESSION['username'] ?? 'Admin');
$initials = strtoupper(substr($un, 0, 1));
?>
<nav class="sidebar">
  <div class="sidebar-logo">
    <h2>Student Enrollment System</h2>
    <span>Registrar Portal</span>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Main</div>
    <a href="<?= $root ?>admin/dashboard.php" class="nav-link">
      <span class="icon"></span> Dashboard
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Academic</div>
    <a href="<?= $root ?>admin/students.php" class="nav-link">
      <span class="icon"></span> Students
    </a>
    <a href="<?= $root ?>admin/courses.php" class="nav-link">
      <span class="icon"></span> Courses
    </a>
    <a href="<?= $root ?>admin/subjects.php" class="nav-link">
      <span class="icon"></span> Subjects
    </a>
    <a href="<?= $root ?>admin/sections.php" class="nav-link">
      <span class="icon"></span> Sections
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Enrollment</div>
    <a href="<?= $root ?>admin/semesters.php" class="nav-link">
      <span class="icon"></span> Semesters
    </a>
    <a href="<?= $root ?>admin/enrollments.php" class="nav-link">
      <span class="icon"></span> Enrollments
    </a>
    <a href="<?= $root ?>admin/schedules.php" class="nav-link">
      <span class="icon"></span> Schedules
    </a>
  </div>

  <div class="sidebar-section">
    <div class="sidebar-section-label">Communication</div>
    <a href="<?= $root ?>admin/announcements.php" class="nav-link">
      <span class="icon"></span> Announcements
    </a>
  </div>

  <div class="sidebar-footer">
    <div class="user-info">
      <div class="user-avatar"><?= $initials ?></div>
      <div>
        <div class="user-name"><?= $un ?></div>
        <div class="user-role">Registrar</div>
      </div>
    </div>
    <a href="<?= $root ?>auth/logout.php" class="btn-logout">
      <span></span> Logout
    </a>
  </div>
</nav>
