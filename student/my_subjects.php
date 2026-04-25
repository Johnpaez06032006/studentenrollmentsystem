<?php
require_once '_guard.php';
$page_title = 'My Subjects';
$sid = $_SESSION['student_id'];

// Active semester
$active_sem = $conn->query("SELECT * FROM semesters WHERE status='active' LIMIT 1")->fetch_assoc();

// All enrollments for this student
$all_enr = $conn->query("
    SELECT e.*, sem.name sem_name, sem.school_year, sem.status sem_status,
           sec.name section_name
    FROM enrollments e
    JOIN semesters sem ON sem.id=e.semester_id
    LEFT JOIN sections sec ON sec.id=e.section_id
    WHERE e.student_id=$sid
    ORDER BY e.enrolled_at DESC
");

// Selected semester filter
$sel_enr_id = intval($_GET['enrollment_id'] ?? 0);

// Default: current semester enrollment
if (!$sel_enr_id && $active_sem) {
    $r = $conn->query("SELECT id FROM enrollments WHERE student_id=$sid AND semester_id={$active_sem['id']} LIMIT 1")->fetch_assoc();
    if ($r) $sel_enr_id = $r['id'];
}
// Fallback: most recent
if (!$sel_enr_id) {
    $r = $conn->query("SELECT id FROM enrollments WHERE student_id=$sid ORDER BY enrolled_at DESC LIMIT 1")->fetch_assoc();
    if ($r) $sel_enr_id = $r['id'];
}

$subjects = [];
$enr_info = null;
$total_units = 0;
if ($sel_enr_id) {
    $enr_info = $conn->query("
        SELECT e.*, sem.name sem_name, sem.school_year, sec.name section_name
        FROM enrollments e
        JOIN semesters sem ON sem.id=e.semester_id
        LEFT JOIN sections sec ON sec.id=e.section_id
        WHERE e.id=$sel_enr_id AND e.student_id=$sid
        LIMIT 1
    ")->fetch_assoc();

    if ($enr_info) {
        $res = $conn->query("
            SELECT s.*, es.id es_id
            FROM enrollment_subjects es
            JOIN subjects s ON s.id=es.subject_id
            WHERE es.enrollment_id=$sel_enr_id
            ORDER BY s.code
        ");
        while ($r=$res->fetch_assoc()) {
            $subjects[] = $r;
            $total_units += $r['units'];
        }
    }
}

include '../includes/header.php';
?>

<div class="page-header">
  <div class="page-header-title"><h1>My Subjects</h1><p>Your enrolled subjects per semester</p></div>
  <a href="enroll.php" class="btn btn-primary"> Modify Enrollment</a>
</div>

<?php if ($all_enr->num_rows === 0): ?>
<div class="card">
  <div class="card-body">
    <div class="empty-state">
      
      <h3>No Enrollments Yet</h3>
      <p>You haven't enrolled in any semester. <a href="enroll.php">Enroll now →</a></p>
    </div>
  </div>
</div>
<?php else: ?>

<!-- Semester selector -->
<div class="card mb-3" style="margin-bottom:20px;">
  <div class="card-body" style="padding:14px 20px;">
    <form method="GET" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;">
      <div>
        <label class="form-label" style="margin-bottom:4px;">View Semester</label>
        <select name="enrollment_id" class="form-control" onchange="this.form.submit()" style="min-width:220px;">
          <?php $all_enr->data_seek(0); while($e=$all_enr->fetch_assoc()): ?>
          <option value="<?= $e['id'] ?>" <?= $e['id']==$sel_enr_id?'selected':'' ?>>
            <?= htmlspecialchars($e['sem_name'].' '.$e['school_year']) ?>
            (<?= ucfirst($e['status']) ?>)
          </option>
          <?php endwhile; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<?php if ($enr_info): ?>

<!-- Enrollment summary -->
<div class="stats-grid" style="margin-bottom:20px;">
  <div class="stat-card blue">
   
    <div><div class="stat-value"><?= count($subjects) ?></div><div class="stat-label">Subjects</div></div>
  </div>
  <div class="stat-card green">
    
    <div><div class="stat-value"><?= $total_units ?></div><div class="stat-label">Total Units</div></div>
  </div>
  <div class="stat-card <?= $enr_info['status']==='approved'?'green':($enr_info['status']==='rejected'?'amber':'cyan') ?>">
    
    <div><div class="stat-value"><?= ucfirst($enr_info['status']) ?></div><div class="stat-label">Enrollment Status</div></div>
  </div>
  <div class="stat-card amber">
    
    <div><div class="stat-value"><?= htmlspecialchars($enr_info['section_name'] ?? '—') ?></div><div class="stat-label">Section</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span class="card-title">
      <?= htmlspecialchars($enr_info['sem_name'].' '.$enr_info['school_year']) ?> — Enrolled Subjects
    </span>
    <span class="badge badge-<?= $enr_info['status']==='approved'?'success':($enr_info['status']==='rejected'?'danger':'warning') ?>">
      <?= ucfirst($enr_info['status']) ?>
    </span>
  </div>
  <?php if (empty($subjects)): ?>
  <div class="card-body">
    <div class="empty-state">
      
      <h3>No Subjects Added</h3>
      <p>Your enrollment has no subjects. <a href="enroll.php">Update enrollment →</a></p>
    </div>
  </div>
  <?php else: ?>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Code</th><th>Subject Name</th><th>Units</th><th>Description</th></tr></thead>
      <tbody>
      <?php $i=1; foreach($subjects as $s): ?>
      <tr>
        <td><?= $i++ ?></td>
        <td><span class="badge badge-info"><?= htmlspecialchars($s['code']) ?></span></td>
        <td><strong><?= htmlspecialchars($s['name']) ?></strong></td>
        <td><?= $s['units'] ?> unit<?= $s['units']>1?'s':'' ?></td>
        <td style="font-size:13px;color:#64748b;"><?= htmlspecialchars($s['description'] ?? '—') ?></td>
      </tr>
      <?php endforeach; ?>
      <tr style="background:#f8fafc;">
        <td colspan="2"><strong>Total</strong></td>
        <td colspan="2"><strong><?= $total_units ?> units</strong></td>
        <td></td>
      </tr>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
