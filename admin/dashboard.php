<?php
require_once '_guard.php';
$page_title = 'Dashboard';

// Stats
$stats = [];
$stats['students']    = $conn->query("SELECT COUNT(*) c FROM students WHERE status='active'")->fetch_assoc()['c'];
$stats['courses']     = $conn->query("SELECT COUNT(*) c FROM courses")->fetch_assoc()['c'];
$stats['subjects']    = $conn->query("SELECT COUNT(*) c FROM subjects")->fetch_assoc()['c'];
$stats['enrollments'] = $conn->query("SELECT COUNT(*) c FROM enrollments")->fetch_assoc()['c'];

// Active semester
$active_sem = $conn->query("SELECT * FROM semesters WHERE status='active' LIMIT 1")->fetch_assoc();

// Recent enrollments
$recent = $conn->query("
    SELECT e.*, s.first_name, s.last_name, s.student_number,
           sem.name sem_name, sem.school_year
    FROM enrollments e
    JOIN students s ON s.id = e.student_id
    JOIN semesters sem ON sem.id = e.semester_id
    ORDER BY e.enrolled_at DESC LIMIT 8
");

// Recent announcements
$ann = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 3");

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title">
    <h1>Admin Dashboard</h1>
    <p>Welcome back, <?= htmlspecialchars($_SESSION['username']) ?>! Here's an overview of the system.</p>
  </div>
  <?php if ($active_sem): ?>
  <span class="badge badge-success">● Active: <?= htmlspecialchars($active_sem['name'].' '.$active_sem['school_year']) ?></span>
  <?php endif; ?>
</div>

<div class="stats-grid">
  <div class="stat-card blue">
    
    <div>
      <div class="stat-value"><?= $stats['students'] ?></div>
      <div class="stat-label">Active Students</div>
    </div>
  </div>
  <div class="stat-card green">
    
    <div>
      <div class="stat-value"><?= $stats['courses'] ?></div>
      <div class="stat-label">Courses</div>
    </div>
  </div>
  <div class="stat-card amber">
    
    <div>
      <div class="stat-value"><?= $stats['subjects'] ?></div>
      <div class="stat-label">Subjects</div>
    </div>
  </div>
  <div class="stat-card cyan">
    
    <div>
      <div class="stat-value"><?= $stats['enrollments'] ?></div>
      <div class="stat-label">Enrollments</div>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;flex-wrap:wrap;">
  <div class="card">
    <div class="card-header">
      <span class="card-title">Recent Enrollments</span>
      <a href="enrollments.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="table-responsive">
      <table>
        <thead><tr><th>Student</th><th>Number</th><th>Semester</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        <?php while ($r = $recent->fetch_assoc()): ?>
        <tr>
          <td><strong><?= htmlspecialchars($r['first_name'].' '.$r['last_name']) ?></strong></td>
          <td><?= htmlspecialchars($r['student_number']) ?></td>
          <td><?= htmlspecialchars($r['sem_name'].' '.$r['school_year']) ?></td>
          <td>
            <?php $sc = $r['status']==='approved'?'success':($r['status']==='rejected'?'danger':'warning'); ?>
            <span class="badge badge-<?= $sc ?>"><?= ucfirst($r['status']) ?></span>
          </td>
          <td><?= date('M d, Y', strtotime($r['enrolled_at'])) ?></td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:20px;">
    <div class="card">
      <div class="card-header">
        <span class="card-title">Quick Links</span>
      </div>
      <div class="card-body" style="display:grid;gap:8px;">
        <a href="students.php" class="btn btn-primary"> Add Student</a>
        <a href="enrollments.php" class="btn btn-secondary"> Manage Enrollments</a>
        <a href="schedules.php" class="btn btn-secondary"> Manage Schedules</a>
        <a href="announcements.php" class="btn btn-secondary"> Post Announcement</a>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <span class="card-title">Latest Announcements</span>
      </div>
      <div class="card-body" style="padding:12px 16px;">
        <?php while ($a = $ann->fetch_assoc()): ?>
        <div style="padding:10px 0;border-bottom:1px solid #f1f5f9;">
          <div style="font-size:13px;font-weight:600;"><?= htmlspecialchars($a['title']) ?></div>
          <div style="font-size:11px;color:#94a3b8;margin-top:3px;"><?= date('M d, Y', strtotime($a['created_at'])) ?></div>
        </div>
        <?php endwhile; ?>
        <a href="announcements.php" class="btn btn-secondary btn-sm mt-1" style="margin-top:10px;">View All</a>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
