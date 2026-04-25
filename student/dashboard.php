<?php
require_once '_guard.php';
$page_title = 'Student Dashboard';
$sid = $_SESSION['student_id'];

// Student info
$student = $conn->query("
    SELECT s.*, c.name course_name, u.username
    FROM students s
    LEFT JOIN courses c ON c.id=s.course_id
    JOIN users u ON u.id=s.user_id
    WHERE s.id=$sid
")->fetch_assoc();

// Active semester
$active_sem = $conn->query("SELECT * FROM semesters WHERE status='active' LIMIT 1")->fetch_assoc();

// Current enrollment
$current_enr = null;
if ($active_sem) {
    $current_enr = $conn->query("
        SELECT e.*, sec.name section_name
        FROM enrollments e
        LEFT JOIN sections sec ON sec.id=e.section_id
        WHERE e.student_id=$sid AND e.semester_id={$active_sem['id']}
        LIMIT 1
    ")->fetch_assoc();
}

// Subject count this semester
$subj_count = 0;
if ($current_enr) {
    $subj_count = $conn->query("SELECT COUNT(*) c FROM enrollment_subjects WHERE enrollment_id={$current_enr['id']}")->fetch_assoc()['c'];
}

// Total units
$total_units = 0;
if ($current_enr) {
    $r = $conn->query("
        SELECT SUM(s.units) total
        FROM enrollment_subjects es
        JOIN subjects s ON s.id=es.subject_id
        WHERE es.enrollment_id={$current_enr['id']}
    ")->fetch_assoc();
    $total_units = $r['total'] ?? 0;
}

// Announcements
$announcements = $conn->query("
    SELECT * FROM announcements
    WHERE target IN ('all','student')
    ORDER BY created_at DESC LIMIT 4
");

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title">
    <h1>Welcome back, <?= htmlspecialchars($student['first_name']) ?>! </h1>
    <p><?= htmlspecialchars($student['student_number']) ?> &mdash; <?= htmlspecialchars($student['course_name'] ?? 'No course assigned') ?> Year <?= $student['year_level'] ?></p>
  </div>

  <!-- active semester -->
  <?php if($active_sem): ?>
  <span class="badge badge-success">● <?= htmlspecialchars($active_sem['name'].' '.$active_sem['school_year']) ?></span>
  <?php endif; ?>
</div>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card blue">
    
    <div>
      <div class="stat-value"><?= $subj_count ?></div>
      <div class="stat-label">Enrolled Subjects</div>
    </div>
  </div>
  <div class="stat-card green">
    
    <div>
      <div class="stat-value"><?= $total_units ?></div>
      <div class="stat-label">Total Units</div>
    </div>
  </div>
  <div class="stat-card amber">
    
    <div>
      <div class="stat-value"><?= $current_enr ? ucfirst($current_enr['status']) : 'N/A' ?></div>
      <div class="stat-label">Enrollment Status</div>
    </div>
  </div>
  <div class="stat-card cyan">
   
    <div>
      <div class="stat-value"><?= htmlspecialchars($current_enr['section_name'] ?? '—') ?></div>
      <div class="stat-label">Section</div>
    </div>
  </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
  <!-- Profile card -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">My Profile</span>
    </div>
    <div class="card-body">
      <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
        <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,#3b82f6,#06b6d4);display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:700;color:#fff;flex-shrink:0;">
          <?= strtoupper(substr($student['first_name'],0,1)) ?>
        </div>
        <div>
          <div style="font-size:18px;font-weight:700;"><?= htmlspecialchars($student['first_name'].' '.$student['last_name']) ?></div>
          <div style="font-size:13px;color:#64748b;"><?= htmlspecialchars($student['email'] ?? '') ?></div>
        </div>
      </div>
      <?php
      $fields = [
        'Student Number' => $student['student_number'],
        'Course'         => $student['course_name'] ?? '—',
        'Year Level'     => 'Year '.$student['year_level'],
        'Gender'         => $student['gender'] ?? '—',
        'Phone'          => $student['phone'] ?? '—',
      ];
      foreach ($fields as $lbl => $val): ?>
      <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid #f1f5f9;font-size:13px;">
        <span style="color:#94a3b8;font-weight:500;"><?= $lbl ?></span>
        <span style="font-weight:600;"><?= htmlspecialchars($val) ?></span>
      </div>
      <?php endforeach; ?>

      <?php if (!$current_enr && $active_sem): ?>
      <div class="alert alert-warning mt-2" style="margin-top:16px;">
        You are not yet enrolled for the current semester.
        <a href="enroll.php" style="font-weight:700;">Enroll now →</a>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Announcements -->
  <div class="card">
    <div class="card-header">
      <span class="card-title">Latest Announcements</span>
      <a href="announcements.php" class="btn btn-secondary btn-sm">View All</a>
    </div>
    <div class="card-body" style="padding:12px 16px;">
      <?php while ($a=$announcements->fetch_assoc()): ?>
      <div class="announcement-card" style="margin-bottom:12px;padding:14px 16px;">
        <h3 style="font-size:14px;"><?= htmlspecialchars($a['title']) ?></h3>
        <p style="font-size:13px;margin-top:6px;"><?= htmlspecialchars(substr($a['content'],0,120)) ?>…</p>
        <div class="meta"><?= date('M d, Y', strtotime($a['created_at'])) ?></div>
      </div>
      <?php endwhile; ?>
    </div>
  </div>
</div>

<!-- Quick actions -->
<div class="card mt-2" style="margin-top:20px;">
  <div class="card-header"><span class="card-title">Quick Actions</span></div>
  <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
    <a href="enroll.php"        class="btn btn-primary"> Enroll in Subjects</a>
    <a href="my_subjects.php"   class="btn btn-secondary"> View My Subjects</a>
    <a href="schedule.php"      class="btn btn-secondary"> View Schedule</a>
    <a href="announcements.php" class="btn btn-secondary"> Announcements</a>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
